<?php

namespace Tests\Feature;

use App\Models\MaintenanceAssignment;
use App\Models\MaintenanceRequest as MR;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * `/api/stats/summary` was fixed so that every status falls in exactly one of its numbers (open, sent back, closed) and they add up to
 * all the requests. The per-person answer next to it kept the old split: a job the person had on their list in the status `returned` (sent
 * back to its reporter) or `completed` (the old finished status) was in `total` and in neither `open` nor `closed`, so a row's numbers did
 * not add up and a person with sent-back work looked as if they had nothing outstanding.
 */
class TechnicianStatsCountEveryStatusTest extends TestCase
{
    use RefreshDatabase;

    private const OPEN = ['pending', 'acknowledged', 'accepted', 'in_progress', 'on_hold'];

    private const CLOSED = ['resolved', 'closed', 'cancelled', 'rejected', 'completed'];

    private User $ann;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ann = User::factory()->create(['role' => 'technician', 'name' => 'Ann Alpha']);
        Cache::flush();
    }

    /** A job in this status with Ann on its team (the way the team dialog leaves it: nobody marked in charge). */
    private function onTheTeam(string $status): MR
    {
        $job = MR::factory()->create(['status' => $status, 'technician_id' => null, 'asset_id' => null]);
        MaintenanceAssignment::create(['maintenance_request_id' => $job->id, 'user_id' => $this->ann->id, 'role' => 'technician', 'is_lead' => false, 'status' => 'in_progress']);

        return $job;
    }

    private function annsRow(): array
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'supervisor']));

        return collect($this->getJson('/api/stats/maintenance/technicians')->assertOk()->json('data'))->firstWhere('id', $this->ann->id);
    }

    public function test_every_status_a_person_is_on_falls_in_exactly_one_of_open_returned_and_closed(): void
    {
        foreach ([...self::OPEN, 'returned', ...self::CLOSED] as $status) {
            $this->onTheTeam($status);
        }

        $row = $this->annsRow();

        $this->assertSame(count(self::OPEN), $row['open'], 'the open ones, not the sent-back one');
        $this->assertSame(1, $row['returned'], 'the one sent back to its reporter');
        $this->assertSame(count(self::CLOSED), $row['closed'], 'resolved, closed, cancelled, rejected and the old "completed"');
        $this->assertSame(11, $row['total']);
        $this->assertSame($row['total'], $row['open'] + $row['returned'] + $row['closed'], 'no job is left out of the three numbers');
    }

    public function test_a_sent_back_job_counts_for_the_person_in_charge_with_no_team_row_too(): void
    {
        // older data and the acknowledge step name the person in charge without a team row: that path counts a sent-back job as well
        MR::factory()->create(['status' => 'returned', 'technician_id' => $this->ann->id, 'asset_id' => null]);
        MR::factory()->create(['status' => 'completed', 'technician_id' => $this->ann->id, 'asset_id' => null]);

        $row = $this->annsRow();

        $this->assertSame(['total' => 2, 'open' => 0, 'returned' => 1, 'closed' => 1], collect($row)->only(['total', 'open', 'returned', 'closed'])->all());
    }

    public function test_a_job_is_still_counted_once_per_person_and_a_deleted_one_not_at_all(): void
    {
        $both = $this->onTheTeam('returned');
        $both->update(['technician_id' => $this->ann->id]);   // in charge AND on the team: one job
        $this->onTheTeam('returned')->delete();                // soft-deleted: nobody's

        $row = $this->annsRow();

        $this->assertSame(['total' => 1, 'returned' => 1], collect($row)->only(['total', 'returned'])->all());
    }

    public function test_the_answer_keeps_its_other_numbers_and_gains_returned(): void
    {
        $this->onTheTeam('in_progress');

        $row = $this->annsRow();

        $this->assertSame(['id', 'name', 'total', 'open', 'returned', 'closed', 'avg_hours'], array_keys($row));
    }

    public function test_an_answer_cached_before_the_new_number_existed_is_not_served(): void
    {
        $this->onTheTeam('in_progress');

        // what the app left in the cache before the new number (60 seconds at most, but a deploy must not hand it to a client that now expects it)
        Cache::put('stats:technician_summary:v2', collect([(object) ['id' => $this->ann->id, 'open_count' => 99, 'closed_count' => 99, 'total_count' => 99, 'avg_hours' => null]]), 60);

        $row = $this->annsRow();

        $this->assertArrayHasKey('returned', $row);
        $this->assertSame(1, $row['total'], 'counted afresh, not read from the old cache');
    }

    public function test_who_may_ask_is_unchanged(): void
    {
        $this->getJson('/api/stats/maintenance/technicians')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(['role' => 'member']));
        $this->getJson('/api/stats/maintenance/technicians')->assertForbidden();
    }
}
