<?php

namespace App\Http\Controllers\MasterBackend\SettingInput;

use App\DataTables\KomponenDataTable;
use App\Exports\SettingInput\KomponenTemplateExport;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\MasterBackend\SettingInput\Komponen;
use App\Models\MasterBackend\SettingRkbu\JenisKategoriRkbu;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class KomponenController extends Controller
{
    private const IMPORT_HEADERS = [
        'kode_jenis_kategori_rkbu',
        'kode_barang',
        'kode_komponen',
        'nama_barang',
        'satuan',
        'spek',
        'harga_barang',
    ];

    public function index()
    {
        $records = Komponen::with('jenis_kategori_rkbu')->orderBy('nama_barang')->get();
        $jenisKategori = JenisKategoriRkbu::query()->orderBy('nama_jenis_kategori_rkbu')->get();

        return view('master_backend.setting_input.manage', [
            'config' => 'komponens',
            'records' => $records,
            'jenis_kategori_rkbu' => $jenisKategori,
        ]);
    }

    public function template()
    {
        $jenisKategori = JenisKategoriRkbu::query()
            ->select('kode_jenis_kategori_rkbu', 'nama_jenis_kategori_rkbu')
            ->orderBy('nama_jenis_kategori_rkbu')
            ->get();

        return Excel::download(
            new KomponenTemplateExport($jenisKategori),
            'template-upload-komponen.xlsx'
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx,xls,csv', 'max:10240'],
        ]);

        try {
            $workbook = IOFactory::load($request->file('file')->getPathname());
            $sheet = $workbook->getSheetByName('Data Komponen') ?? $workbook->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        } catch (Throwable $exception) {
            return back()->withErrors([
                'file' => 'File tidak dapat dibaca. Silakan gunakan template upload komponen.',
            ]);
        }

        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'File belum berisi baris data komponen.']);
        }

        $headers = array_map(function ($header) {
            $header = Str::lower(trim(str_replace("\xEF\xBB\xBF", '', (string) $header)));
            return Str::of($header)->replace([' ', '-'], '_')->toString();
        }, array_shift($rows));
        if (count($headers) !== count(array_unique($headers))) {
            return back()->withErrors(['file' => 'File memiliki nama kolom yang berulang.']);
        }

        $missingHeaders = array_diff(self::IMPORT_HEADERS, $headers);
        if ($missingHeaders !== []) {
            return back()->withErrors([
                'file' => 'Header template tidak sesuai. Kolom wajib: ' . implode(', ', self::IMPORT_HEADERS) . '.',
            ]);
        }

        if (count($rows) > 5000) {
            return back()->withErrors(['file' => 'Maksimal 5.000 baris komponen dalam satu kali upload.']);
        }

        $headerPositions = array_flip($headers);
        $kategoriByKode = JenisKategoriRkbu::query()
            ->get(['id_jenis_kategori_rkbu', 'kode_jenis_kategori_rkbu'])
            ->groupBy(fn ($kategori) => Str::lower(trim($kategori->kode_jenis_kategori_rkbu)));
        $prepared = [];
        $errors = [];
        $seenCodes = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $row = array_values($row);
            $data = [];
            foreach (self::IMPORT_HEADERS as $header) {
                $data[$header] = trim((string) ($row[$headerPositions[$header]] ?? ''));
            }

            if (collect($data)->every(fn ($value) => $value === '')) {
                continue;
            }

            $categoryCode = Str::lower($data['kode_jenis_kategori_rkbu']);
            $categories = $kategoriByKode->get($categoryCode, collect());
            if ($categories->count() !== 1) {
                $reason = $categories->isEmpty() ? 'tidak ditemukan' : 'terdaftar lebih dari satu kali';
                $errors[] = "Baris {$line}: kode jenis kategori '{$data['kode_jenis_kategori_rkbu']}' {$reason}.";
                continue;
            }

            $validator = Validator::make($data, [
                'kode_jenis_kategori_rkbu' => ['required', 'string', 'max:255'],
                'kode_barang' => ['required', 'string', 'max:255'],
                'kode_komponen' => ['required', 'string', 'max:255'],
                'nama_barang' => ['required', 'string', 'max:255'],
                'satuan' => ['required', 'string', 'max:255'],
                'spek' => ['required', 'string'],
                'harga_barang' => ['required', 'integer', 'min:0'],
            ]);
            if ($validator->fails()) {
                $errors[] = "Baris {$line}: " . implode('; ', $validator->errors()->all());
                continue;
            }

            $normalizedCode = Str::lower($data['kode_komponen']);
            if (isset($seenCodes[$normalizedCode])) {
                $errors[] = "Baris {$line}: kode komponen '{$data['kode_komponen']}' duplikat di dalam file.";
                continue;
            }
            $seenCodes[$normalizedCode] = true;

            $prepared[] = [
                'id_jenis_kategori_rkbu' => $categories->first()->id_jenis_kategori_rkbu,
                'kode_barang' => $data['kode_barang'],
                'kode_komponen' => $data['kode_komponen'],
                'nama_barang' => $data['nama_barang'],
                'satuan' => $data['satuan'],
                'spek' => $data['spek'],
                'harga_barang' => (int) $data['harga_barang'],
            ];
        }

        if ($prepared === [] && $errors === []) {
            $errors[] = 'File tidak berisi baris data komponen.';
        }

        if ($prepared !== []) {
            $existingCodes = Komponen::query()
                ->whereIn('kode_komponen', collect($prepared)->pluck('kode_komponen')->unique())
                ->pluck('kode_komponen')
                ->map(fn ($code) => Str::lower($code))
                ->all();

            foreach ($prepared as $index => $data) {
                if (in_array(Str::lower($data['kode_komponen']), $existingCodes, true)) {
                    $errors[] = "Kode komponen '{$data['kode_komponen']}' sudah terdaftar.";
                    unset($prepared[$index]);
                }
            }
        }

        if ($errors !== []) {
            return back()->withErrors([
                'file' => implode(' ', array_slice($errors, 0, 20))
                    . (count($errors) > 20 ? ' Kesalahan lainnya: ' . (count($errors) - 20) . '.' : ''),
            ]);
        }

        DB::transaction(function () use ($prepared): void {
            foreach ($prepared as $data) {
                Komponen::query()->create($data);
            }
        });

        return redirect()->route('komponens.index')
            ->with('success', count($prepared) . ' data komponen berhasil diimpor.');
    }

    public function create()
    {
        $komponens              = Komponen::all();
        $jenis_kategori_rkbu    = JenisKategoriRkbu::all();
        return view('master_backend.setting_input.komponen.create', compact('jenis_kategori_rkbu'), [
            'title'         => 'Halaman Komponen',
            'title2'        => 'Komponen',
            'routePrefix'   => 'komponens',
            'komponens'     => $komponens
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'id_jenis_kategori_rkbu' => ['required', 'uuid', Rule::exists('jenis_kategori_rkbus', 'id_jenis_kategori_rkbu')],
            'kode_barang' => ['required', 'string', 'max:255'],
            'kode_komponen' => ['required', 'string', 'max:255', Rule::unique('komponens', 'kode_komponen')],
            'nama_barang' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:255'],
            'spek' => ['required', 'string', 'max:10000'],
            'harga_barang' => ['required', 'integer', 'min:0', 'max:9223372036854775807'],
        ]);
        Komponen::create($data);

        return redirect()->route('komponens.index')->with('success', 'Komponen berhasil ditambahkan.');
    }

    public function show(Komponen $komponen)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $komponens = Komponen::with('jenis_kategori_rkbu')->findOrFail($id);
        $jenis_kategori_rkbu    = JenisKategoriRkbu::all();
        return view('master_backend.setting_input.komponen.edit', compact('komponens', 'jenis_kategori_rkbu'), [
            'title'         => 'Halaman Komponen',
            'title2'        => 'Komponen',
            'routePrefix'   => 'komponens',
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Komponen $komponen)
    {
        $data = $request->validate([
            'id_jenis_kategori_rkbu' => ['required', 'uuid', Rule::exists('jenis_kategori_rkbus', 'id_jenis_kategori_rkbu')],
            'kode_barang' => ['required', 'string', 'max:255'],
            'kode_komponen' => ['required', 'string', 'max:255', Rule::unique('komponens', 'kode_komponen')->ignore($komponen->id_komponen, 'id_komponen')],
            'nama_barang' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:255'],
            'spek' => ['required', 'string', 'max:10000'],
            'harga_barang' => ['required', 'integer', 'min:0', 'max:9223372036854775807'],
        ]);
        $komponen->update($data);

        return redirect()->route('komponens.index')->with('success', 'Komponen berhasil diperbarui.');
    }

    public function destroy(Komponen $komponen)
    {
        $komponen->delete();

        return redirect()->route('komponens.index')
            ->with('success', 'Komponen berhasil dihapus.');
    }
}
