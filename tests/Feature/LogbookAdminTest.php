<?php

namespace Tests\Feature;

use App\Models\LabDocument;
use App\Models\LabLogbook;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogbookAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->student = User::factory()->create([
            'role' => 'mahasiswa',
        ]);
    }

    public function test_public_can_access_welcome_landing_page(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('Absensi / Logbook');
        $response->assertSee('Jadwal Peminjaman');
    }

    public function test_public_can_access_jadwal_page(): void
    {
        $response = $this->get(route('jadwal'));
        $response->assertStatus(200);
        $response->assertSee('Jadwal');
    }

    public function test_public_can_access_and_filter_logbook_page(): void
    {
        LabLogbook::create([
            'name' => 'Budi Kemarin',
            'nim' => '12345',
            'purpose' => 'Riset',
            'entry_at' => Carbon::yesterday(),
        ]);

        LabLogbook::create([
            'name' => 'Siti Hari Ini',
            'nim' => '67890',
            'purpose' => 'Belajar',
            'entry_at' => Carbon::now(),
        ]);

        // Default view: shows today
        $responseToday = $this->get(route('logbook.index'));
        $responseToday->assertStatus(200);
        $responseToday->assertSee('Siti Hari Ini');
        $responseToday->assertDontSee('Budi Kemarin');

        // Filter yesterday's date
        $responseYesterday = $this->get(route('logbook.index', ['date' => Carbon::yesterday()->toDateString()]));
        $responseYesterday->assertStatus(200);
        $responseYesterday->assertSee('Budi Kemarin');
        $responseYesterday->assertDontSee('Siti Hari Ini');

        // Filter by month
        $responseMonth = $this->get(route('logbook.index', [
            'month' => Carbon::now()->month,
            'year' => Carbon::now()->year,
        ]));
        $responseMonth->assertStatus(200);
        $responseMonth->assertSee('Siti Hari Ini');
    }

    public function test_admin_can_access_logbook_management(): void
    {
        LabLogbook::create([
            'name' => 'Pengunjung Test',
            'nim' => '998877',
            'purpose' => 'Kunjungan Harian',
            'entry_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.logbook.index'));
        $response->assertStatus(200);
        $response->assertSee('Pengunjung Test');
        $response->assertSee('Download Spreadsheet (Excel/CSV)');
    }

    public function test_mahasiswa_cannot_access_admin_logbook_management(): void
    {
        $response = $this->actingAs($this->student)->get(route('admin.logbook.index'));
        $response->assertStatus(403);
    }

    public function test_admin_can_export_logbook_to_spreadsheet_csv(): void
    {
        LabLogbook::create([
            'name' => 'Andi Pengunjung',
            'nim' => '2023001',
            'purpose' => 'Praktikum Bisnis',
            'entry_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.logbook.export'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // Verify CSV content stream
        $content = $response->streamedContent();
        $this->assertStringContainsString('Andi Pengunjung', $content);
        $this->assertStringContainsString('2023001', $content);
        $this->assertStringContainsString('Praktikum Bisnis', $content);
        $this->assertStringContainsString('Nama Lengkap', $content);
    }

    public function test_documents_include_pedoman_dan_template(): void
    {
        $pedoman = LabDocument::create([
            'title' => 'Pedoman Penggunaan Website Lab Booking',
            'filename' => 'pedoman_penggunaan_website.pdf',
            'path' => 'documents/pedoman_penggunaan_website.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 2688,
            'is_active' => true,
        ]);

        $response = $this->get(route('documents.view', $pedoman->id));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
