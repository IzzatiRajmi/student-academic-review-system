<?php

namespace Tests\Feature;

use App\Models\ReviewRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InProgressStatusTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function pendingRequest(): ReviewRequest
    {
        return ReviewRequest::where('subject_code', 'KPF3012')->firstOrFail(); // Syamimi's pending request
    }

    private function openProcessPage(ReviewRequest $r)
    {
        return $this->actingAs($this->user('admin'))->get("/admin/requests/{$r->id}/process");
    }

    public function test_clicking_process_sets_in_progress(): void
    {
        $r = $this->pendingRequest();

        $this->openProcessPage($r)->assertOk()->assertSee('In Progress');
        $this->assertSame('In Progress', $r->fresh()->status);
        $this->assertNull($r->fresh()->processed_at);
    }

    public function test_student_sees_in_progress_status(): void
    {
        $this->openProcessPage($this->pendingRequest());

        $this->actingAs($this->user('syamimi'))
            ->get('/student/dashboard')
            ->assertSee('In Progress')
            ->assertViewHas('stats', fn ($s) => $s['in_progress'] === 1 && $s['pending'] === 0);
    }

    public function test_cancel_puts_request_back_to_pending(): void
    {
        $r = $this->pendingRequest();
        $this->openProcessPage($r);

        $this->post("/admin/requests/{$r->id}/cancel")->assertRedirect('/admin/requests/pending');
        $this->assertSame('Pending', $r->fresh()->status);
    }

    public function test_released_after_30_minutes_without_decision(): void
    {
        $r = $this->pendingRequest();
        $this->openProcessPage($r);

        $this->travel(31)->minutes();
        $this->actingAs($this->user('syamimi'))->get('/student/dashboard');

        $this->assertSame('Pending', $r->fresh()->status);
    }

    public function test_kept_in_progress_within_30_minutes(): void
    {
        $r = $this->pendingRequest();
        $this->openProcessPage($r);

        $this->travel(10)->minutes();
        $this->actingAs($this->user('syamimi'))->get('/student/dashboard');

        $this->assertSame('In Progress', $r->fresh()->status);
    }

    public function test_student_cannot_update_or_delete_in_progress_request(): void
    {
        $r = $this->pendingRequest();
        $this->openProcessPage($r);

        $this->actingAs($this->user('syamimi'))
            ->get("/student/requests/{$r->id}/edit")
            ->assertRedirect('/student/requests')
            ->assertSessionHas('error', 'This request is being processed by the administrator and can no longer be updated.');

        $this->delete("/student/requests/{$r->id}")
            ->assertSessionHas('error', 'Only pending requests can be deleted.');
        $this->assertModelExists($r);
    }

    public function test_in_progress_request_can_be_approved(): void
    {
        $r = $this->pendingRequest();
        $this->openProcessPage($r);

        $this->post("/admin/requests/{$r->id}/process", ['decision' => 'Approved', 'admin_remarks' => 'Re-marked.'])
            ->assertRedirect('/admin/requests/pending');
        $this->assertSame('Approved', $r->fresh()->status);
    }

    public function test_cancel_does_not_change_processed_request(): void
    {
        $approved = ReviewRequest::where('status', 'Approved')->firstOrFail();

        $this->actingAs($this->user('admin'))->post("/admin/requests/{$approved->id}/cancel");
        $this->assertSame('Approved', $approved->fresh()->status);
    }

    public function test_student_cannot_open_process_page(): void
    {
        $r = $this->pendingRequest();

        $this->actingAs($this->user('syamimi'))->get("/admin/requests/{$r->id}/process")
            ->assertRedirect('/student/dashboard');
        $this->assertSame('Pending', $r->fresh()->status);
    }

    public function test_duplicate_subject_blocked_while_in_progress(): void
    {
        $this->openProcessPage($this->pendingRequest());

        $this->actingAs($this->user('syamimi'))
            ->post('/student/requests', [
                'review_category_id' => 1,
                'subject_code' => 'KPF3012',
                'justification' => ReviewRequest::reasonsFor('Semakan Markah Peperiksaan')[0],
            ])
            ->assertSessionHasErrors('subject_code');
    }
}