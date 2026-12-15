<?php

namespace Tests\Feature;

use App\Models\ReviewCategory;
use App\Models\ReviewRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentRequestTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->user('syamimi'));
    }

    private function categoryId(): int
    {
        return ReviewCategory::where('name', 'Semakan Gred Akhir')->value('id');
    }

        }

    private function reason(int $i = 0): string
    {
        return ReviewRequest::REASONS[$i];
    }

    private function otherStudentsRequest(): ReviewRequest
    {
    {
        return ReviewRequest::where('user_id', $this->user('aminah')->id)->firstOrFail();
    }

    private function approvedOwnRequest(): ReviewRequest
    {
        return ReviewRequest::where('user_id', $this->user('syamimi')->id)->where('status', 'Approved')->firstOrFail();
    }

    public function test_tc08_invalid_input_is_rejected_and_kept(): void
    {
    {
        $this->from('/student/requests/create')
            ->post('/student/requests', ['subject_code' => 'ab12', 'justification' => 'I typed my own reason'])
            ->assertRedirect('/student/requests/create')
            ->assertSessionHasErrors([
                'review_category_id' => 'Please choose a review category.',
                'subject_code' => 'Use 3 letters followed by 4 digits, e.g. DES3083.',
                'justification' => 'Please choose a reason from the list.',
            ])
            ->assertSessionHasInput('subject_code', 'ab12');
    }

    public function test_tc08b_unknown_category_is_rejected(): void
    {
        $this->post('/student/requests', ['review_category_id' => 999, 'subject_code' => 'DES3083', 'justification' => $this->reason()])
            ->assertSessionHasErrors(['review_category_id' => 'Please choose a valid review category.']);
    }

    public function test_tc09_duplicate_pending_subject_is_rejected(): void
    {
        $this->post('/student/requests', ['review_category_id' => $this->categoryId(), 'subject_code' => 'KPF3012', 'justification' => $this->reason()])
            ->assertSessionHasErrors(['subject_code' => 'You already have a pending request for this subject.']);
    }

    public function test_tc10_valid_request_is_saved_as_pending(): void
    {
        $this->get('/student/requests/create')->assertOk()->assertSee('Semakan Markah Peperiksaan');

        $this->post('/student/requests', ['review_category_id' => $this->categoryId(), 'subject_code' => 'des 3083', 'justification' => $this->reason(4)])
            ->assertRedirect('/student/requests')
            ->assertSessionHas('success', 'Request for DES3083 submitted successfully.');

        $this->assertDatabaseHas('review_requests', [
            'user_id' => $this->user('syamimi')->id,
            'review_category_id' => $this->categoryId(),
            'subject_code' => 'DES3083',
            'status' => 'Pending',
        ]);
        $this->get('/student/dashboard')->assertViewHas('stats', fn ($s) => $s['total'] === 4 && $s['pending'] === 2);
    }

    public function test_tc11_own_pending_request_can_be_updated(): void
    {
        $r = ReviewRequest::where('subject_code', 'KPF3012')->firstOrFail();

        $this->get("/student/requests/{$r->id}/edit")->assertOk()->assertSee('Update Academic Review Request');
        $this->put("/student/requests/{$r->id}", ['review_category_id' => $this->categoryId(), 'subject_code' => 'KPF3012', 'justification' => $this->reason(1)])
            ->assertRedirect('/student/requests')
            ->assertSessionHas('success');

        $r->refresh();
        $this->assertSame($this->reason(1), $r->justification);
        $this->assertSame($this->categoryId(), $r->review_category_id);
    }
    public function test_tc12_approved_request_cannot_be_updated(): void
    {
        $r = $this->approvedOwnRequest();

        $this->get("/student/requests/{$r->id}/edit")
            ->assertRedirect('/student/requests')
            ->assertSessionHas('error', 'This request has already been approved and can no longer be updated.');

        $this->put("/student/requests/{$r->id}", ['review_category_id' => $this->categoryId(), 'subject_code' => 'XYZ1234', 'justification' => $this->reason()])
            ->assertRedirect('/student/requests');
        $this->assertNotSame('XYZ1234', $r->fresh()->subject_code);
    }

    public function test_tc13_cannot_open_another_students_request(): void
    {
        $this->get("/student/requests/{$this->otherStudentsRequest()->id}/edit")->assertNotFound();
    }

    public function test_tc14_approved_request_cannot_be_deleted(): void
    {
        $r = $this->approvedOwnRequest();

        $this->delete("/student/requests/{$r->id}")
            ->assertSessionHas('error', 'Only pending requests can be deleted.');
        $this->assertModelExists($r);
    }

    public function test_tc15_cannot_delete_another_students_request(): void
    {
        $r = $this->otherStudentsRequest();

        $this->delete("/student/requests/{$r->id}")->assertSessionHas('error', 'Request not found.');
        $this->assertModelExists($r);
    }

    public function test_tc16_own_pending_request_can_be_deleted(): void
    {
        $r = ReviewRequest::where('subject_code', 'KPF3012')->firstOrFail();

        $this->delete("/student/requests/{$r->id}", ['back' => 'dashboard'])
            ->assertRedirect('/student/dashboard')
            ->assertSessionHas('success', 'Request for KPF3012 deleted.');
        $this->assertModelMissing($r);
    }

    }

    public function test_tc24_reason_outside_dropdown_is_rejected(): void
    {
        $this->post('/student/requests', ['review_category_id' => $this->categoryId(), 'subject_code' => 'DES3083', 'justification' => '<script>alert(1)</script>'])
            ->assertSessionHasErrors(['justification' => 'Please choose a reason from the list.']);
        $this->assertDatabaseMissing('review_requests', ['subject_code' => 'DES3083']);
    }

    public function test_form_shows_reason_dropdown(): void
    {
        $this->get('/student/requests/create')
            ->assertOk()
            ->assertSee('Reason for Review')
            ->assertSee(ReviewRequest::REASONS[0]);
    }

    public function test_student_only_sees_own_requests(): void
    {
        $this->get('/student/requests')
            ->assertOk()
            ->assertSee('KPF3012')
            ->assertSee('Semakan Markah Peperiksaan')
            ->assertDontSee('KPF3022'); // Aminah's request
    }
}
