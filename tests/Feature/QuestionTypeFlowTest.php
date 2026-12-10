<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountSession;
use App\Livewire\Cases\Index as CaseIndex;
use App\Livewire\Cases\Show as CaseShow;
use App\Models\ConsultationCase;
use App\Models\Redaction;
use App\Models\User;
use App\Services\RedactionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class QuestionTypeFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_dis_can_select_multiple_question_types_and_reload_them(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('selectedQuestionTypes', ['identification', 'other'])
            ->set('otherQuestionTypeDetail', 'คำถามเฉพาะตามแนวทางของโรงพยาบาล')
            ->call('saveQuestionTypes')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('consultation_case_question_types', [
            'consultation_case_id' => $case->id,
            'type' => 'identification',
            'other_detail' => null,
        ]);
        $this->assertDatabaseHas('consultation_case_question_types', [
            'consultation_case_id' => $case->id,
            'type' => 'other',
            'other_detail' => 'คำถามเฉพาะตามแนวทางของโรงพยาบาล',
        ]);

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->assertSee('Identification')
            ->assertSee('อื่นๆ (โปรดระบุ)')
            ->assertSet('otherQuestionTypeDetail', 'คำถามเฉพาะตามแนวทางของโรงพยาบาล');
    }

    public function test_other_requires_detail_and_unknown_types_are_rejected_server_side(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create();

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('selectedQuestionTypes', ['other'])
            ->call('saveQuestionTypes')
            ->assertHasErrors('otherQuestionTypeDetail');

        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('selectedQuestionTypes', ['not-a-question-type'])
            ->set('otherQuestionTypeDetail', 'ไม่ควรบันทึก')
            ->call('saveQuestionTypes')
            ->assertHasErrors('selectedQuestionTypes.0');

        $this->assertDatabaseCount('consultation_case_question_types', 0);
    }

    public function test_question_type_filter_is_team_only_and_requesters_do_not_see_metadata(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $admin = User::factory()->create(['roles' => ['requester', 'admin']]);
        $identificationCase = ConsultationCase::factory()->create([
            'requester_id' => $owner->id,
            'subject' => 'First queue case',
        ]);
        $availabilityCase = ConsultationCase::factory()->create([
            'requester_id' => $otherOwner->id,
            'subject' => 'Second queue case',
        ]);
        DB::table('consultation_case_question_types')->insert([
            [
                'consultation_case_id' => $identificationCase->id,
                'type' => 'identification',
                'other_detail' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'consultation_case_id' => $availabilityCase->id,
                'type' => 'availability',
                'other_detail' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseIndex::class)
            ->assertSee('First queue case')
            ->assertSee('Second queue case')
            ->set('questionTypeFilter', 'identification')
            ->assertSee('First queue case')
            ->assertDontSee('Second queue case');

        $this->actingAs($owner)->withSession(['account_session_version' => $owner->session_version]);
        Livewire::test(CaseIndex::class)
            ->set('questionTypeFilter', 'availability')
            ->assertSee('First queue case')
            ->assertDontSee('Second queue case')
            ->assertDontSee('Identification')
            ->assertDontSee('คำถามเฉพาะตามแนวทางของโรงพยาบาล');

        $this->actingAs($admin)->withSession(['account_session_version' => $admin->session_version]);
        Livewire::test(CaseIndex::class)
            ->set('questionTypeFilter', 'identification')
            ->assertDontSee('Identification')
            ->assertDontSee('First queue case');
    }

    public function test_redaction_and_role_revocation_block_question_type_writes(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create();
        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);

        $stale = Livewire::test(CaseShow::class, ['case' => $case->id]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->set('selectedQuestionTypes', ['other'])
            ->set('otherQuestionTypeDetail', 'ข้อมูลก่อนปกปิด')
            ->call('saveQuestionTypes')
            ->assertHasNoErrors();

        app(RedactionManager::class)->redactCase($case->id, $dis);

        $stale->set('selectedQuestionTypes', ['availability'])
            ->call('saveQuestionTypes')
            ->assertHasErrors('case');
        $this->assertDatabaseCount('consultation_case_question_types', 0);
        $this->assertDatabaseHas('redactions', [
            'target_type' => ConsultationCase::class,
            'target_id' => $case->id,
            'field' => 'question_types',
        ]);

        $activeCase = ConsultationCase::factory()->create(['requester_id' => $dis->id]);
        $dis->update(['roles' => ['requester']]);
        $component = app(CaseShow::class);
        $component->mount($activeCase->id);
        $component->selectedQuestionTypes = ['identification'];

        try {
            $component->saveQuestionTypes();
            $this->fail('A revoked DIS account must not write question types');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_existing_case_without_question_types_can_still_be_closed(): void
    {
        $dis = User::factory()->create(['roles' => ['requester', 'dis']]);
        $case = ConsultationCase::factory()->create(['status' => 'in_progress']);

        $this->actingAs($dis)->withSession(['account_session_version' => $dis->session_version]);
        Livewire::test(CaseShow::class, ['case' => $case->id])
            ->call('closeCase')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('consultation_cases', ['id' => $case->id, 'status' => 'closed']);
    }
}
