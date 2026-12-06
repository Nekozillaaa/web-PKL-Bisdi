<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\LabItem;
use App\Models\Laboratory;
use App\Models\User;
use App\Notifications\BookingStatusUpdatedNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ItemReturnAndCategoryTest extends TestCase
{
    use RefreshDatabase;

    private Laboratory $lab;

    private User $admin;

    private User $student;

    private LabItem $laptop;

    private LabItem $projector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lab = Laboratory::create([
            'name' => 'Lab Bisnis Digital',
            'description' => 'Laboratorium Bisnis Digital',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'nim_nip' => '1000001',
        ]);

        $this->student = User::factory()->create([
            'role' => 'mahasiswa',
            'nim_nip' => '2023001',
        ]);

        $this->laptop = LabItem::create([
            'laboratory_id' => $this->lab->id,
            'name' => 'Laptop ASUS VivoBook',
            'code' => 'LPT-001',
            'total_quantity' => 5,
            'available_quantity' => 5,
            'condition' => 'good',
            'is_active' => true,
        ]);

        $this->projector = LabItem::create([
            'laboratory_id' => $this->lab->id,
            'name' => 'Proyektor Epson',
            'code' => 'PRJ-001',
            'total_quantity' => 2,
            'available_quantity' => 2,
            'condition' => 'good',
            'is_active' => true,
        ]);
    }

    public function test_create_booking_form_displays_activity_category_options(): void
    {
        $response = $this->actingAs($this->student)->get(route('bookings.create'));

        $response->assertStatus(200);
        $response->assertSee('Jenis Peminjaman');
        $response->assertSee('Hanya Pinjam Lab');
        $response->assertSee('Hanya Pinjam Barang');
        $response->assertSee('Kategori Kegiatan');
        $response->assertSee('Seminar Proposal');
        $response->assertSee('Seminar Hasil');
        $response->assertSee('Pengerjaan Tugas');
        $response->assertSee('Lainnya');
    }

    public function test_booking_stores_valid_activity_category_including_lainnya_and_rejects_invalid(): void
    {
        Notification::fake();

        $startTime = Carbon::tomorrow()->setTime(9, 0)->format('Y-m-d H:i:s');
        $endTime = Carbon::tomorrow()->setTime(11, 0)->format('Y-m-d H:i:s');

        // Invalid category rejected
        $invalidResponse = $this->actingAs($this->student)->post(route('bookings.store'), [
            'booking_type' => 'lab_only',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'activity_category' => 'rapat_umum',
            'purpose' => 'Tes kategori invalid',
        ]);
        $invalidResponse->assertSessionHasErrors('activity_category');

        // Empty category from form rejected
        $emptyResponse = $this->actingAs($this->student)->post(route('bookings.store'), [
            'booking_type' => 'lab_only',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'activity_category' => '',
            'purpose' => 'Tes kategori kosong',
        ]);
        $emptyResponse->assertSessionHasErrors('activity_category');

        // Valid category 'lainnya' saved and displayed
        $lainnyaResponse = $this->actingAs($this->student)->post(route('bookings.store'), [
            'booking_type' => 'lab_only',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'activity_category' => 'lainnya',
            'purpose' => 'Workshop Riset Tambahan',
        ]);
        $lainnyaResponse->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->student->id,
            'activity_category' => 'lainnya',
            'booking_type' => 'lab_only',
        ]);

        // Valid category 'seminar_proposal' saved on different slot
        $validResponse = $this->actingAs($this->student)->post(route('bookings.store'), [
            'booking_type' => 'lab_only',
            'start_time' => Carbon::tomorrow()->setTime(13, 0)->format('Y-m-d H:i:s'),
            'end_time' => Carbon::tomorrow()->setTime(15, 0)->format('Y-m-d H:i:s'),
            'activity_category' => 'seminar_proposal',
            'purpose' => 'Seminar Proposal Skripsi Sistem Bisnis',
        ]);
        $validResponse->assertRedirect(route('dashboard'));

        $booking = Booking::where('purpose', 'Seminar Proposal Skripsi Sistem Bisnis')->firstOrFail();

        $detailResponse = $this->actingAs($this->student)->get(route('bookings.show', $booking->id));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Seminar Proposal');
        $detailResponse->assertSee('NPM/NIP:');

        // Admin can filter dashboard by activity_category
        $filterHit = $this->actingAs($this->admin)->get(route('dashboard', ['activity_category' => 'seminar_proposal']));
        $filterHit->assertStatus(200);
        $filterHit->assertSee('Seminar Proposal Skripsi Sistem Bisnis');

        $filterMiss = $this->actingAs($this->admin)->get(route('dashboard', ['activity_category' => 'seminar_hasil']));
        $filterMiss->assertStatus(200);
        $filterMiss->assertDontSee('Seminar Proposal Skripsi Sistem Bisnis');
    }

    public function test_lab_only_and_item_only_do_not_conflict_with_each_other(): void
    {
        Notification::fake();

        $student2 = User::factory()->create([
            'role' => 'mahasiswa',
            'nim_nip' => '2023002',
        ]);

        $startTime = Carbon::tomorrow()->setTime(10, 0)->format('Y-m-d H:i:s');
        $endTime = Carbon::tomorrow()->setTime(12, 0)->format('Y-m-d H:i:s');

        // Student 1 books lab_only (no items)
        $this->actingAs($this->student)->post(route('bookings.store'), [
            'booking_type' => 'lab_only',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'activity_category' => 'seminar_proposal',
            'purpose' => 'Seminar Proposal di Ruangan Lab',
        ])->assertRedirect(route('dashboard'));

        // Student 2 cannot book another lab_only at the same time (room conflict)
        $this->actingAs($student2)->post(route('bookings.store'), [
            'booking_type' => 'lab_only',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'activity_category' => 'seminar_hasil',
            'purpose' => 'Bentrok Ruangan Lab',
        ])->assertSessionHasErrors('error');

        // Student 2 fails item_only if no items selected
        $this->actingAs($student2)->post(route('bookings.store'), [
            'booking_type' => 'item_only',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'activity_category' => 'pengerjaan_tugas',
            'purpose' => 'Lupa pilih barang',
        ])->assertSessionHasErrors('error');

        // Student 2 CAN book item_only at the EXACT SAME TIME without room conflict!
        $itemOnlyResponse = $this->actingAs($student2)->post(route('bookings.store'), [
            'booking_type' => 'item_only',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'activity_category' => 'pengerjaan_tugas',
            'purpose' => 'Pinjam Proyektor untuk Kelas Lain',
            'items' => [
                $this->projector->id => 1,
            ],
        ]);
        $itemOnlyResponse->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('bookings', [
            'user_id' => $student2->id,
            'booking_type' => 'item_only',
            'purpose' => 'Pinjam Proyektor untuk Kelas Lain',
        ]);

        // Opposite order: at a different slot, student2 books item_only first, then student1 books lab_only -> succeeds!
        $slot2Start = Carbon::tomorrow()->addDay()->setTime(10, 0)->format('Y-m-d H:i:s');
        $slot2End = Carbon::tomorrow()->addDay()->setTime(12, 0)->format('Y-m-d H:i:s');

        $this->actingAs($student2)->post(route('bookings.store'), [
            'booking_type' => 'item_only',
            'start_time' => $slot2Start,
            'end_time' => $slot2End,
            'activity_category' => 'lainnya',
            'purpose' => 'Pinjam Laptop Saja',
            'items' => [
                $this->laptop->id => 2,
            ],
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($this->student)->post(route('bookings.store'), [
            'booking_type' => 'lab_only',
            'start_time' => $slot2Start,
            'end_time' => $slot2End,
            'activity_category' => 'seminar_hasil',
            'purpose' => 'Pinjam Ruangan Lab Saja',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_mahasiswa_cannot_access_admin_returns_pages(): void
    {
        $booking = Booking::create([
            'user_id' => $this->student->id,
            'laboratory_id' => $this->lab->id,
            'start_time' => Carbon::tomorrow()->setTime(9, 0),
            'end_time' => Carbon::tomorrow()->setTime(11, 0),
            'purpose' => 'Pengerjaan Tugas Akhir',
            'activity_category' => 'pengerjaan_tugas',
            'status' => 'approved',
        ]);

        $this->actingAs($this->student)->get(route('admin.returns.index'))->assertStatus(403);
        $this->actingAs($this->student)->get(route('admin.returns.show', $booking->id))->assertStatus(403);
        $this->actingAs($this->student)->post(route('admin.returns.store', $booking->id), [])->assertStatus(403);
    }

    public function test_admin_can_record_partial_and_full_item_return_like_library_system(): void
    {
        Notification::fake();

        $booking = Booking::create([
            'user_id' => $this->student->id,
            'laboratory_id' => $this->lab->id,
            'start_time' => Carbon::tomorrow()->setTime(10, 0),
            'end_time' => Carbon::tomorrow()->setTime(12, 0),
            'purpose' => 'Seminar Hasil Penelitian',
            'activity_category' => 'seminar_hasil',
            'status' => 'pending',
        ]);

        $laptopLoan = BookingItem::create([
            'booking_id' => $booking->id,
            'lab_item_id' => $this->laptop->id,
            'quantity' => 3,
            'returned_quantity' => 0,
            'return_status' => 'borrowed',
        ]);

        $projectorLoan = BookingItem::create([
            'booking_id' => $booking->id,
            'lab_item_id' => $this->projector->id,
            'quantity' => 1,
            'returned_quantity' => 0,
            'return_status' => 'borrowed',
        ]);

        // Cannot record return while booking is still pending
        $pendingReturn = $this->actingAs($this->admin)->post(route('admin.returns.store', $booking->id), [
            'items' => [
                $laptopLoan->id => ['return_qty' => 1, 'return_condition' => 'good'],
            ],
        ]);
        $pendingReturn->assertSessionHasErrors('error');

        // Approve booking -> available_quantity decreases
        $this->actingAs($this->admin)->patch(route('bookings.status', $booking->id), [
            'status' => 'approved',
        ])->assertSessionHas('success');

        $this->assertEquals(2, $this->laptop->fresh()->available_quantity);
        $this->assertEquals(1, $this->projector->fresh()->available_quantity);

        // Returns index lists the active loan
        $indexResponse = $this->actingAs($this->admin)->get(route('admin.returns.index', ['return_state' => 'active']));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Laptop ASUS VivoBook');
        $indexResponse->assertSee('0/3 kembali');

        // Validation rejects returning more than borrowed
        $excessResponse = $this->actingAs($this->admin)->post(route('admin.returns.store', $booking->id), [
            'items' => [
                $laptopLoan->id => ['return_qty' => 10, 'return_condition' => 'good'],
            ],
        ]);
        $excessResponse->assertSessionHasErrors('error');

        // Partial return: 2 laptops returned, 0 projector returned
        $partialResponse = $this->actingAs($this->admin)->post(route('admin.returns.store', $booking->id), [
            'items' => [
                $laptopLoan->id => [
                    'return_qty' => 2,
                    'return_condition' => 'good',
                    'return_notes' => '2 unit dikembalikan tepat waktu',
                ],
                $projectorLoan->id => [
                    'return_qty' => 0,
                    'return_condition' => 'good',
                ],
            ],
            'complete_booking' => '1',
        ]);
        $partialResponse->assertRedirect(route('admin.returns.show', $booking->id));
        $partialResponse->assertSessionHas('success');

        $laptopLoan->refresh();
        $this->assertEquals(2, $laptopLoan->returned_quantity);
        $this->assertEquals('partial', $laptopLoan->return_status);
        $this->assertEquals($this->admin->id, $laptopLoan->received_by);
        $this->assertNotNull($laptopLoan->returned_at);

        // Stock partially restored (2 + 2 = 4)
        $this->assertEquals(4, $this->laptop->fresh()->available_quantity);
        // Booking stays approved because items remain unreturned
        $this->assertEquals('approved', $booking->fresh()->status);

        // Full remaining return: 1 laptop + 1 projector with complete_booking=1
        $finalResponse = $this->actingAs($this->admin)->post(route('admin.returns.store', $booking->id), [
            'items' => [
                $laptopLoan->id => [
                    'return_qty' => 1,
                    'return_condition' => 'slightly_damaged',
                    'return_notes' => 'Charger sedikit lecet',
                ],
                $projectorLoan->id => [
                    'return_qty' => 1,
                    'return_condition' => 'good',
                    'return_notes' => 'Lengkap dengan kabel HDMI',
                ],
            ],
            'complete_booking' => '1',
        ]);
        $finalResponse->assertRedirect(route('admin.returns.show', $booking->id));
        $finalResponse->assertSessionHas('success');

        $this->assertDatabaseHas('booking_items', [
            'id' => $laptopLoan->id,
            'returned_quantity' => 3,
            'return_status' => 'returned',
            'return_condition' => 'slightly_damaged',
            'return_notes' => 'Charger sedikit lecet',
        ]);
        $this->assertDatabaseHas('booking_items', [
            'id' => $projectorLoan->id,
            'returned_quantity' => 1,
            'return_status' => 'returned',
        ]);

        // Stock fully restored
        $this->assertEquals(5, $this->laptop->fresh()->available_quantity);
        $this->assertEquals(2, $this->projector->fresh()->available_quantity);

        // Booking auto-completed and student notified
        $this->assertEquals('completed', $booking->fresh()->status);
        Notification::assertSentTo($this->student, BookingStatusUpdatedNotification::class);

        // Audit log recorded
        $this->assertDatabaseHas('audit_logs', [
            'booking_id' => $booking->id,
            'action' => 'items_returned',
        ]);
    }

    public function test_lost_returned_item_does_not_restore_available_stock_and_overdue_blocks_new_loans(): void
    {
        // Create an overdue approved booking with 2 projectors still unreturned
        $overdueBooking = Booking::create([
            'user_id' => $this->student->id,
            'laboratory_id' => $this->lab->id,
            'start_time' => Carbon::yesterday()->setTime(9, 0),
            'end_time' => Carbon::yesterday()->setTime(11, 0),
            'purpose' => 'Seminar Kemarin Belum Kembali',
            'activity_category' => 'seminar_proposal',
            'status' => 'approved',
        ]);

        $loanItem = BookingItem::create([
            'booking_id' => $overdueBooking->id,
            'lab_item_id' => $this->projector->id,
            'quantity' => 2,
            'returned_quantity' => 0,
            'return_status' => 'borrowed',
        ]);
        $this->projector->update(['available_quantity' => 0]);

        // Overdue filter shows this booking
        $overduePage = $this->actingAs($this->admin)->get(route('admin.returns.index', ['return_state' => 'overdue']));
        $overduePage->assertStatus(200);
        $overduePage->assertSee('Terlambat');

        // Another booking requesting 1 projector fails because all 2 projectors are overdue & unreturned
        $newResponse = $this->actingAs($this->student)->post(route('bookings.store'), [
            'start_time' => Carbon::tomorrow()->setTime(13, 0)->format('Y-m-d H:i:s'),
            'end_time' => Carbon::tomorrow()->setTime(15, 0)->format('Y-m-d H:i:s'),
            'activity_category' => 'pengerjaan_tugas',
            'purpose' => 'Pinjam proyektor padahal stok belum kembali',
            'items' => [
                $this->projector->id => 1,
            ],
        ]);
        $newResponse->assertSessionHasErrors('error');

        // Mark 1 returned in good condition and 1 lost -> only 1 added back to available_quantity
        // Since each booking_item has a single return_condition for the submission, return 1 good first, then 1 lost
        $this->actingAs($this->admin)->post(route('admin.returns.store', $overdueBooking->id), [
            'items' => [
                $loanItem->id => ['return_qty' => 1, 'return_condition' => 'good'],
            ],
        ])->assertSessionHas('success');

        $this->assertEquals(1, $this->projector->fresh()->available_quantity);

        $this->actingAs($this->admin)->post(route('admin.returns.store', $overdueBooking->id), [
            'items' => [
                $loanItem->id => ['return_qty' => 1, 'return_condition' => 'lost', 'return_notes' => 'Hilang saat acara'],
            ],
            'complete_booking' => '1',
        ])->assertSessionHas('success');

        // Lost unit must NOT restore available_quantity beyond 1
        $this->assertEquals(1, $this->projector->fresh()->available_quantity);
        $this->assertEquals('completed', $overdueBooking->fresh()->status);
    }
}
