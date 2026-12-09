<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebPortalTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (User::count() === 0) {
            $this->seed(DatabaseSeeder::class);
        }
    }

    public function test_login_web_dan_dashboard_semua_peran(): void
    {
        $this->get('/login')->assertStatus(200);

        // Login gagal
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'Salah',
        ])->assertSessionHasErrors('username');

        // Login Admin berhasil -> dashboard menampilkan statistik per perangkat daerah & prioritas
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'Admin#2026',
        ])->assertRedirect(route('dashboard'));

        $this->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Jumlah Permintaan per Perangkat Daerah')
            ->assertSee('Jumlah Permintaan per Prioritas');

        // Master halaman dapat dibuka Admin
        $this->get('/master/perangkat-daerah')->assertStatus(200);
        $this->get('/master/pengguna')->assertStatus(200);
    }

    public function test_rbac_web_dan_ajax_filter_serta_validasi_unggahan_lampiran(): void
    {
        Storage::fake('local');

        $opDinas = User::where('username', 'operator.dinas')->firstOrFail();
        $this->actingAs($opDinas);

        // Operator dilarang membuka halaman master admin (403)
        $this->get('/master/pengguna')->assertStatus(403);

        // Endpoint AJAX filter berjalan tanpa error
        $this->getJson('/permintaan/data?status=diajukan')
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        // Unggah file berbahaya (.php) wajib ditolak validasi server
        $maliciousFile = UploadedFile::fake()->create('shell.php', 20, 'application/x-php');
        $this->post('/permintaan', [
            'judul' => 'Permintaan Uji Validasi Lampiran',
            'jenis' => 'aplikasi_baru',
            'deskripsi' => 'Deskripsi pengujian keamanan unggah file berbahaya.',
            'target_tanggal' => now()->addWeeks(2)->format('Y-m-d'),
            'lampiran' => [$maliciousFile],
        ])->assertSessionHasErrors('lampiran.0');

        // Unggah file PDF > 2MB (2500 KB) wajib ditolak
        $oversizedPdf = UploadedFile::fake()->create('besar.pdf', 2500, 'application/pdf');
        $this->post('/permintaan', [
            'judul' => 'Permintaan Uji Ukuran File',
            'jenis' => 'aplikasi_baru',
            'deskripsi' => 'Deskripsi pengujian batas ukuran 2 MB.',
            'target_tanggal' => now()->addWeeks(2)->format('Y-m-d'),
            'lampiran' => [$oversizedPdf],
        ])->assertSessionHasErrors('lampiran.0');

        // Unggah PDF valid <= 2MB berhasil disimpan di private storage
        $validPdf = UploadedFile::fake()->create('dokumen_kak.pdf', 300, 'application/pdf');
        $response = $this->post('/permintaan', [
            'judul' => 'Sistem Uji Lampiran Resmi PDF',
            'jenis' => 'aplikasi_baru',
            'deskripsi' => 'Deskripsi pengajuan permintaan dengan lampiran PDF valid.',
            'target_tanggal' => now()->addWeeks(3)->format('Y-m-d'),
            'lampiran' => [$validPdf],
        ]);

        $created = Permintaan::where('judul', 'Sistem Uji Lampiran Resmi PDF')->firstOrFail();
        $response->assertRedirect(route('permintaan.show', $created));
        $this->assertCount(1, $created->lampiran);

        // Pemohon asli dapat membuka pratinjau inline PDF (200)
        $this->get(route('permintaan.lampiran.preview', [$created, $created->lampiran->first()]))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        // Operator dari OPD lain (Kecamatan B) dilarang melihat detail, pratinjau, & mengunduh lampiran (403)
        $opKec = User::where('username', 'operator.kecamatan')->firstOrFail();
        $this->actingAs($opKec);
        $this->get(route('permintaan.show', $created))->assertStatus(403);
        $this->get(route('permintaan.lampiran.preview', [$created, $created->lampiran->first()]))->assertStatus(403);
        $this->get(route('permintaan.lampiran', [$created, $created->lampiran->first()]))->assertStatus(403);
    }
}
