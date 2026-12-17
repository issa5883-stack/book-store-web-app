<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Book;
use App\Models\Comment;
use App\Models\Download;
use App\Models\Login;
use App\Models\Rating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserStatisticsTest extends TestCase
{
    use RefreshDatabase;

    private function signInAsAdmin(): void
    {
        $admin = Admin::create(['name' => 'Admin', 'email' => 'admin@test.com', 'password' => 'secret123']);
        $this->withSession(['admin_id' => $admin->id]);
    }

    /**
     * Each user leads a different ranking; "Idle" has no activity at all.
     */
    private function createActivity(): void
    {
        $users = collect(['Rater', 'Uploader', 'Commenter', 'Visitor', 'Idle'])
            ->mapWithKeys(fn (string $name) => [$name => User::factory()->create(['name' => $name])]);

        Rating::factory()->count(3)->for($users['Rater'])->create();
        Rating::factory()->for($users['Uploader'])->create();
        Book::factory()->count(4)->fromUser()->create(['user_id' => $users['Uploader']->id]);
        Comment::factory()->count(2)->for($users['Commenter'])->create();
        Comment::factory()->for($users['Rater'])->create();
        Download::factory()->count(5)->for($users['Commenter'])->create();
        Download::factory()->count(2)->for($users['Uploader'])->create();
        Login::factory()->count(6)->for($users['Visitor'])->create();
        Login::factory()->count(2)->for($users['Rater'])->create();
    }

    /**
     * @param  list<string>  $expectedNames
     */
    #[TestWith(['activity', ['Uploader', 'Rater', 'Commenter']])]
    #[TestWith(['ratings', ['Rater', 'Uploader']])]
    #[TestWith(['downloads', ['Commenter', 'Uploader']])]
    #[TestWith(['uploads', ['Uploader']])]
    #[TestWith(['comments', ['Commenter', 'Rater']])]
    #[TestWith(['logins', ['Visitor', 'Rater']])]
    public function test_each_leaderboard_ranks_users_by_its_metric(string $metric, array $expectedNames): void
    {
        $this->createActivity();

        $this->assertSame($expectedNames, User::leaderboard($metric)->pluck('name')->all());
    }

    public function test_the_statistics_page_shows_the_ranking(): void
    {
        $this->createActivity();
        $this->signInAsAdmin();

        $this->get(route('admin.statistics.index', ['metric' => 'ratings']))
            ->assertOk()
            ->assertSeeInOrder(['Most active users', 'Rater', 'Uploader'])
            ->assertDontSee('Idle');

        $this->get(route('admin.statistics.index', ['metric' => 'unknown']))->assertOk();
    }

    public function test_the_statistics_page_is_paginated_without_extra_queries_per_user(): void
    {
        Login::factory()->count(2)->create();
        $this->signInAsAdmin();

        DB::enableQueryLog();
        $this->get(route('admin.statistics.index', ['metric' => 'logins']))->assertOk();
        $queriesForTwoUsers = count(DB::getQueryLog());

        Login::factory()->count(14)->create();
        DB::flushQueryLog();
        $this->get(route('admin.statistics.index', ['metric' => 'logins']))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 15 && $users->total() === 16);

        $this->assertSame($queriesForTwoUsers, count(DB::getQueryLog()));
    }

    public function test_every_successful_login_is_recorded(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'wrong']);
        $this->assertSame(0, $user->logins()->count());

        foreach (range(1, 2) as $ignored) {
            $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'secret123']);
            $this->post(route('logout'));
        }

        $this->assertSame(2, $user->logins()->count());
    }

    public function test_regular_users_cannot_open_the_new_admin_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.statistics.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.comments.index'))->assertRedirect(route('admin.login'));
    }

    public function test_new_admin_pages_render_in_arabic(): void
    {
        $this->createActivity();
        $this->signInAsAdmin();
        $this->withSession(['locale' => 'ar']);

        $this->get(route('admin.statistics.index'))->assertOk()->assertSee('إحصائيات المستخدمين')->assertDontSee('Total activity');
        $this->get(route('admin.comments.index'))->assertOk()->assertSee('التعليقات');
    }
}
