<?php

namespace Database\Seeders;

use App\Models\Asesmens;
use App\Models\InstrukturProdi;
use App\Models\Prodi;
use App\Models\Sertifikasi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Data dummy berbahasa Inggris untuk screenshot dan demo portofolio.
 * Semua nama orang dan lembaga fiktif.
 *
 * Jalankan di database terpisah yang masih kosong:
 *   php artisan migrate --seed --seeder=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /** Mahasiswa per prodi yang belum pernah dinilai (kartu "Not Assessed"). */
    private const AWAITING_PER_PROGRAM = 3;

    /**
     * results = [Kompeten, Tidak Kompeten, Tidak Hadir]
     * certifications = [nama, lembaga, level, tanggal, kode skema]
     */
    private const PROGRAMS = [
        'Information Systems' => [
            'code' => '11',
            'instructor' => ['Olivia Hartono', 'olivia_hartono'],
            'results' => [42, 8, 2],
            'certifications' => [
                ['Web Application Development', 'Northbridge Skills Board', 'Nasional', '2026-07-14', 'IS.WEB.001'],
                ['Database Administration', 'Northbridge Skills Board', 'Nasional', '2026-03-10', 'IS.DBA.001'],
                ['Business Process Analysis', 'Meridian Certification Council', 'Internasional', '2025-10-21', 'IS.BPA.001'],
                ['UI/UX Design Fundamentals', 'Meridian Certification Council', 'Internasional', '2025-05-15', 'IS.UIX.001'],
                ['IT Project Management', 'Northbridge Skills Board', 'Nasional', '2024-11-12', 'IS.PMG.001'],
            ],
            // Belum punya hasil, dipakai untuk layar Student Assessment.
            'upcoming' => ['Data Analytics Associate', 'Meridian Certification Council', 'Internasional', '2026-12-01', 'IS.DAT.001'],
        ],
        'Informatics Engineering' => [
            'code' => '12',
            'instructor' => ['Daniel Wirawan', 'daniel_wirawan'],
            'results' => [38, 6, 3],
            'certifications' => [
                ['Cloud Computing Foundations', 'Meridian Certification Council', 'Internasional', '2026-05-19', 'IE.CLD.001'],
                ['Network Engineering Basics', 'Northbridge Skills Board', 'Nasional', '2025-08-26', 'IE.NET.001'],
                ['Software Testing Essentials', 'Northbridge Skills Board', 'Nasional', '2024-09-17', 'IE.QAT.001'],
            ],
        ],
        'Mechanical Engineering' => [
            'code' => '13',
            'instructor' => ['Marcus Santoso', 'marcus_santoso'],
            'results' => [29, 9, 2],
            'certifications' => [
                ['CAD Drafting and Design', 'Ironvale Technical Board', 'Nasional', '2026-04-22', 'ME.CAD.001'],
                ['CNC Machine Operation', 'Ironvale Technical Board', 'Nasional', '2025-06-11', 'ME.CNC.001'],
            ],
        ],
        'Accounting' => [
            'code' => '14',
            'instructor' => ['Helen Gunawan', 'helen_gunawan'],
            'results' => [33, 5, 1],
            'certifications' => [
                ['Financial Reporting', 'Meridian Certification Council', 'Internasional', '2026-06-09', 'AC.FIN.001'],
                ['Tax Administration', 'Northbridge Skills Board', 'Nasional', '2025-09-23', 'AC.TAX.001'],
            ],
        ],
    ];

    /** Hasil untuk akun mahasiswa demo, satu per sertifikasi Information Systems. */
    private const DEMO_STUDENT_RESULTS = [
        'Kompeten', 'Kompeten', 'Tidak Kompeten', 'Kompeten', 'Tidak Hadir',
    ];

    private const FIRST_NAMES = [
        'Alya', 'Bima', 'Clara', 'Dewa', 'Elena', 'Farel', 'Gita', 'Hugo', 'Intan', 'Jonas',
        'Kirana', 'Leo', 'Mira', 'Niko', 'Prisca', 'Raka', 'Sinta', 'Tara', 'Vino', 'Yuna',
    ];

    private const LAST_NAMES = [
        'Adiputra', 'Budiman', 'Cahyono', 'Darmadi', 'Effendi',
        'Halim', 'Kusuma', 'Lesmana', 'Permadi', 'Wijaya',
    ];

    private string $password;

    private int $nameIndex = 0;

    private int $certificateNumber = 0;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder tidak boleh dijalankan di production.');
        }

        if (User::exists() || Prodi::exists()) {
            throw new RuntimeException('Database sudah berisi data. Jalankan DemoSeeder di database demo yang kosong.');
        }

        $this->password = Hash::make('password');

        DB::transaction(function () {
            $this->user('Alex Morgan', 'admin', 'admin');

            foreach (self::PROGRAMS as $name => $program) {
                $this->seedProgram($name, $program);
            }
        });
    }

    private function seedProgram(string $name, array $program): void
    {
        $prodi = Prodi::create(['nama_prodi' => $name, 'status' => true]);

        [$instructorName, $instructorUsername] = $program['instructor'];
        $instructor = $this->user($instructorName, $instructorUsername, 'instruktur', [
            'nip' => '1990' . $program['code'] . '0001',
        ]);
        InstrukturProdi::create(['instruktur_id' => $instructor->id, 'prodi_id' => $prodi->id]);

        $certifications = array_map(
            fn (array $row) => $this->certification($prodi, $row),
            $program['certifications']
        );

        if (isset($program['upcoming'])) {
            $this->certification($prodi, $program['upcoming']);
        }

        $remaining = array_combine(['Kompeten', 'Tidak Kompeten', 'Tidak Hadir'], $program['results']);
        $studentNumber = 0;

        if ($name === 'Information Systems') {
            $student = $this->student($prodi, $program['code'], ++$studentNumber, 'Maya Pranata', 'maya_pranata');

            foreach (self::DEMO_STUDENT_RESULTS as $i => $status) {
                $this->assessment($student, $certifications[$i], $instructor, $status);
                $remaining[$status]--;
            }
        }

        $i = 0;
        foreach ($remaining as $status => $count) {
            for ($n = 0; $n < $count; $n++) {
                $student = $this->student($prodi, $program['code'], ++$studentNumber);
                $this->assessment($student, $certifications[$i++ % count($certifications)], $instructor, $status);
            }
        }

        for ($n = 0; $n < self::AWAITING_PER_PROGRAM; $n++) {
            $this->student($prodi, $program['code'], ++$studentNumber);
        }
    }

    private function certification(Prodi $prodi, array $row): Sertifikasi
    {
        [$name, $institution, $level, $date, $code] = $row;

        return Sertifikasi::create([
            'prodi_id' => $prodi->id,
            'nama_sertifikasi' => $name,
            'lembaga' => $institution,
            'level' => $level,
            'tanggal_sertifikasi' => $date,
            'scheme_code' => $code,
            'status' => true,
        ]);
    }

    private function assessment(User $student, Sertifikasi $certification, User $instructor, string $status): void
    {
        $assessment = new Asesmens([
            'user_id' => $student->id,
            'sertifikasi_id' => $certification->id,
            'instruktur_id' => $instructor->id,
            'status_kompetensi' => $status,
            'tanggal_asesmen' => $certification->tanggal_sertifikasi,
            'certificate_code' => $status === 'Kompeten'
                ? sprintf('%s-%06d', $certification->scheme_code, ++$this->certificateNumber)
                : null,
        ]);

        // Halaman Competency Status mengurutkan berdasarkan created_at.
        $assessment->created_at = $certification->tanggal_sertifikasi;
        $assessment->save();
    }

    private function student(Prodi $prodi, string $code, int $number, ?string $name = null, ?string $username = null): User
    {
        if ($name === null) {
            $first = self::FIRST_NAMES[$this->nameIndex % count(self::FIRST_NAMES)];
            $last = self::LAST_NAMES[intdiv($this->nameIndex, count(self::FIRST_NAMES))];
            $this->nameIndex++;

            $name = "{$first} {$last}";
            $username = strtolower("{$first}_{$last}");
        }

        return $this->user($name, $username, 'mahasiswa', [
            'prodi_id' => $prodi->id,
            'nim' => sprintf('24%s%04d', $code, $number),
        ]);
    }

    private function user(string $name, string $username, string $role, array $extra = []): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => str_replace('_', '.', $username) . '@example.com',
            'password' => $this->password,
            'role' => $role,
            'status' => true,
            ...$extra,
        ]);
    }
}
