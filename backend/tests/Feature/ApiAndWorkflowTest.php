<?php

namespace Tests\Feature;

use App\Models\Permintaan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ApiAndWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (User::count() === 0) {
            $this->seed(DatabaseSeeder::class);
        }
    }

    public function test_login_berhasil_dan_gagal_401_serta_validasi_422(): void
    {
        // Validasi 422 bila kosong
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonStructure(['success', 'message', 'errors']);

        // Login gagal 401
        $this->postJson('/api/login', [
            'username' => 'admin',
            'password' => 'SalahPassword',
        ])
            ->assertStatus(401)
            ->assertJson(['success' => false]);

        // Login berhasil 200 menggunakan username wajib Bagian 5.2
        $res = $this->postJson('/api/login', [
            'username' => 'admin',
            'password' => 'Admin#2026',
        ])
            ->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['token', 'user' => ['id', 'nama', 'username', 'peran']],
            ]);

        $token = $res->json('data.token');

        // GET /api/me
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('data.username', 'admin');

        // POST /api/logout
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_operator_tidak_bisa_akses_permintaan_opd_lain_403(): void
    {
        $loginOpDinas = $this->postJson('/api/login', [
            'username' => 'operator.dinas',
            'password' => 'Operator#2026',
        ])->assertStatus(200);

        $token = $loginOpDinas->json('data.token');
        $opDinas = User::where('username', 'operator.dinas')->firstOrFail();

        // Daftar permintaan hanya boleh mengembalikan milik Dinas Contoh A
        $list = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/permintaan?page=1&per_page=50')
            ->assertStatus(200)
            ->assertJsonStructure(['success', 'message', 'data', 'meta' => ['page', 'per_page', 'total']]);

        foreach ($list->json('data') as $row) {
            $this->assertEquals($opDinas->perangkat_daerah_id, $row['perangkat_daerah_id']);
        }

        // Mencoba akses ID milik Kecamatan Contoh B wajib ditolak 403
        $milikOpdLain = Permintaan::where('perangkat_daerah_id', '!=', $opDinas->perangkat_daerah_id)->firstOrFail();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/permintaan/' . $milikOpdLain->id)
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        // ID yang tidak ada di DB wajib 404
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/permintaan/999999')
            ->assertStatus(404)
            ->assertJson(['success' => false]);

        // Permintaan milik sendiri yang memiliki lampiran menyertakan signed preview_path & viewer_path
        $milikSendiri = Permintaan::where('perangkat_daerah_id', $opDinas->perangkat_daerah_id)
            ->whereHas('lampiran')
            ->firstOrFail();

        $detailRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/permintaan/' . $milikSendiri->id)
            ->assertStatus(200);

        $previewPath = $detailRes->json('data.lampiran.0.preview_path');
        $viewerPath = $detailRes->json('data.lampiran.0.viewer_path');
        $this->assertNotEmpty($previewPath);
        $this->assertNotEmpty($viewerPath);

        // Signed URL sah -> 200, sedangkan signature diubah -> 403
        $this->get($previewPath)->assertStatus(200);
        $this->get($viewerPath)->assertStatus(200);
        $this->get($previewPath . 'tampered')->assertStatus(403);
    }

    public function test_alur_lengkap_6_status_dan_penolakan_transisi_ilegal(): void
    {
        $opToken = $this->postJson('/api/login', ['username' => 'operator.dinas', 'password' => 'Operator#2026'])->json('data.token');
        $adminToken = $this->postJson('/api/login', ['username' => 'admin', 'password' => 'Admin#2026'])->json('data.token');
        $dev1 = User::where('username', 'dev1')->firstOrFail();
        $dev1Token = $this->postJson('/api/login', ['username' => 'dev1', 'password' => 'Dev#2026'])->json('data.token');
        $dev2Token = $this->postJson('/api/login', ['username' => 'dev2', 'password' => 'Dev#2026'])->json('data.token');

        // 1. Operator membuat permintaan baru -> status diajukan
        $created = $this->withHeader('Authorization', 'Bearer ' . $opToken)
            ->postJson('/api/permintaan', [
                'judul' => 'Aplikasi Uji Alur End-to-End Otomatis',
                'jenis' => 'aplikasi_baru',
                'deskripsi' => 'Deskripsi lengkap pengujian otomatis seluruh perpindahan status.',
                'target_tanggal' => now()->addMonth()->format('Y-m-d'),
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'diajukan');

        $id = $created->json('data.id');

        // 2. Transisi ilegal: lompat langsung diajukan -> disetujui harus ditolak 422
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/permintaan/{$id}/status", [
                'status' => 'disetujui',
                'prioritas' => 'tinggi',
                'developer_id' => $dev1->id,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // 3. Admin memverifikasi: diajukan -> diverifikasi
        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/permintaan/{$id}/status", ['status' => 'diverifikasi'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'diverifikasi');

        // 4. Admin mencoba menyetujui tanpa prioritas & developer -> ditolak 422
        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/permintaan/{$id}/status", ['status' => 'disetujui'])
            ->assertStatus(422);

        // 5. Admin menyetujui dengan prioritas & developer dev1: diverifikasi -> disetujui
        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/permintaan/{$id}/status", [
                'status' => 'disetujui',
                'prioritas' => 'tinggi',
                'developer_id' => $dev1->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'disetujui');

        // 6. Developer lain (dev2) mencoba mengakses atau mengerjakan -> ditolak 403
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $dev2Token)
            ->patchJson("/api/permintaan/{$id}/status", ['status' => 'dikerjakan'])
            ->assertStatus(403);

        // 7. dev1 memulai pengerjaan: disetujui -> dikerjakan
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
            ->patchJson("/api/permintaan/{$id}/status", ['status' => 'dikerjakan'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'dikerjakan');

        // 8. dev1 menambah catatan progres
        $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
            ->postJson("/api/permintaan/{$id}/progres", ['catatan' => 'Modul autentikasi selesai dibuat.'])
            ->assertStatus(200);

        // 9. dev1 mencoba menyelesaikan sebelum semua step selesai -> ditolak 422
        $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
            ->patchJson("/api/permintaan/{$id}/status", [
                'status' => 'selesai',
                'catatan_penyelesaian' => 'Mencoba tutup sebelum step selesai.',
            ])
            ->assertStatus(422);

        // 10. Cek tahapan otomatis terbentuk dan selesaikan semua leaf sub-step dengan bukti PDF
        $detailData = $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
            ->getJson("/api/permintaan/{$id}")
            ->assertStatus(200)
            ->json('data');

        $this->assertNotEmpty($detailData['tahapan']);

        // Selesaikan tanpa file bukti pada step wajib_bukti harus ditolak 422
        $firstLeafId = ! empty($detailData['tahapan'][0]['sub_tahapan'])
            ? $detailData['tahapan'][0]['sub_tahapan'][0]['id']
            : $detailData['tahapan'][0]['id'];
        $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
            ->postJson("/api/permintaan/{$id}/tahapan/{$firstLeafId}", [
                'status' => 'selesai',
                'catatan_hasil' => 'Tanpa unggah file bukti',
            ])
            ->assertStatus(422);

        // Melompati urutan ke step berikutnya sebelum step pertama selesai harus ditolak 422
        if (count($detailData['tahapan']) > 1) {
            $secondStep = $detailData['tahapan'][1];
            $secondLeafId = ! empty($secondStep['sub_tahapan'])
                ? $secondStep['sub_tahapan'][0]['id']
                : $secondStep['id'];
            $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
                ->post("/api/permintaan/{$id}/tahapan/{$secondLeafId}", [
                    'status' => 'selesai',
                    'catatan_hasil' => 'Mencoba loncat urutan',
                    'bukti' => UploadedFile::fake()->create('loncat.pdf', 64, 'application/pdf'),
                ], ['Accept' => 'application/json'])
                ->assertStatus(422);
        }

        foreach ($detailData['tahapan'] as $step) {
            $targets = ! empty($step['sub_tahapan']) ? $step['sub_tahapan'] : [$step];
            foreach ($targets as $leaf) {
                $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
                    ->post("/api/permintaan/{$id}/tahapan/{$leaf['id']}", [
                        'status' => 'selesai',
                        'catatan_hasil' => 'Selesai dikerjakan: ' . $leaf['nama_tahapan'],
                        'bukti' => UploadedFile::fake()->create('bukti.pdf', 64, 'application/pdf'),
                    ], ['Accept' => 'application/json'])
                    ->assertStatus(200);
            }
        }

        // 11. dev1 mencoba menyelesaikan tanpa catatan penyelesaian -> ditolak 422
        $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
            ->patchJson("/api/permintaan/{$id}/status", ['status' => 'selesai'])
            ->assertStatus(422);

        // 12. dev1 menyelesaikan setelah seluruh step & bukti tuntas -> selesai
        $final = $this->withHeader('Authorization', 'Bearer ' . $dev1Token)
            ->patchJson("/api/permintaan/{$id}/status", [
                'status' => 'selesai',
                'catatan_penyelesaian' => 'Seluruh modul telah selesai dan diserahterimakan.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'selesai')
            ->assertJsonPath('data.progres_persen', 100);

        $this->assertGreaterThanOrEqual(6, count($final->json('data.riwayat_status')));
    }
}
