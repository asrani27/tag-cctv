<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usulan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RtUserTest extends TestCase
{
    use RefreshDatabase;

    private User $kelurahanUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kelurahanUser = User::factory()->kelurahan('Pemurus Dalam')->create();
    }

    public function test_kelurahan_can_create_rt_user_linked_to_itself(): void
    {
        $response = $this->actingAs($this->kelurahanUser)->post(route('rt-users.store'), [
            'name' => 'Ketua RT 05 Pemurus Dalam',
            'email' => 'rt05.pemurusdalam@banjarmasinkota.go.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('rt-users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'rt05.pemurusdalam@banjarmasinkota.go.id',
            'role' => User::ROLE_RT,
            'kelurahan_user_id' => $this->kelurahanUser->id,
            'is_active' => true,
        ]);
    }

    public function test_rt_user_resolves_kelurahan_name_from_its_kelurahan_account(): void
    {
        $rtUser = User::factory()->rt($this->kelurahanUser)->create();

        $this->assertTrue($rtUser->isRt());
        $this->assertTrue($rtUser->hasKelurahanScope());
        $this->assertFalse($rtUser->isKelurahan());
        $this->assertFalse($rtUser->hasDefaultPassword());
        $this->assertEquals('Pemurus Dalam', $rtUser->getKelurahanName());
    }

    public function test_kelurahan_cannot_edit_or_delete_rt_user_of_another_kelurahan(): void
    {
        $otherKelurahan = User::factory()->kelurahan('Melayu')->create();
        $otherRt = User::factory()->rt($otherKelurahan)->create();

        $this->actingAs($this->kelurahanUser)->get(route('rt-users.edit', $otherRt))->assertForbidden();
        $this->actingAs($this->kelurahanUser)->put(route('rt-users.update', $otherRt), [
            'name' => 'Diubah',
            'email' => $otherRt->email,
        ])->assertForbidden();
        $this->actingAs($this->kelurahanUser)->delete(route('rt-users.destroy', $otherRt))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otherRt->id, 'name' => $otherRt->name]);
    }

    public function test_kelurahan_can_toggle_status_and_delete_own_rt_user(): void
    {
        $rtUser = User::factory()->rt($this->kelurahanUser)->create();

        $this->actingAs($this->kelurahanUser)->patch(route('rt-users.toggle-status', $rtUser))
            ->assertRedirect(route('rt-users.index'));
        $this->assertFalse($rtUser->fresh()->is_active);

        $this->actingAs($this->kelurahanUser)->delete(route('rt-users.destroy', $rtUser))
            ->assertRedirect(route('rt-users.index'));
        $this->assertDatabaseMissing('users', ['id' => $rtUser->id]);
    }

    public function test_rt_user_is_redirected_to_usulans_and_cannot_manage_rt_users_or_surveys(): void
    {
        $rtUser = User::factory()->rt($this->kelurahanUser)->create();

        $this->actingAs($rtUser)->get(route('dashboard'))->assertRedirect(route('usulans.index'));
        $this->actingAs($rtUser)->get(route('surveys.index'))->assertRedirect(route('usulans.index'));
        $this->actingAs($rtUser)->get(route('rt-users.index'))->assertForbidden();
        $this->actingAs($rtUser)->get(route('rt-users.create'))->assertForbidden();
    }

    public function test_rt_user_sees_only_usulans_of_its_kelurahan(): void
    {
        $rtUser = User::factory()->rt($this->kelurahanUser)->create();
        $otherUser = User::factory()->create();

        Usulan::factory()->create([
            'user_id' => $otherUser->id,
            'kelurahan' => 'Pemurus Dalam',
            'nama_lokasi' => 'Pos Kamling RT 05 Pemurus Dalam',
        ]);
        Usulan::factory()->create([
            'user_id' => $otherUser->id,
            'kelurahan' => 'Melayu',
            'nama_lokasi' => 'Simpang Melayu',
        ]);

        $response = $this->actingAs($rtUser)->get(route('usulans.index'));

        $response->assertStatus(200);
        $response->assertSee('Pos Kamling RT 05 Pemurus Dalam');
        $response->assertDontSee('Simpang Melayu');
    }

    public function test_rt_user_can_create_usulan_for_its_kelurahan(): void
    {
        $rtUser = User::factory()->rt($this->kelurahanUser)->create();

        $this->actingAs($rtUser)->get(route('usulans.create'))
            ->assertStatus(200)
            ->assertSee('Pemurus Dalam');

        $response = $this->actingAs($rtUser)->post(route('usulans.store'), [
            'jenis' => Usulan::JENIS_CCTV,
            'nama_lokasi' => 'Gang',
            'kelurahan' => 'Pemurus Dalam',
            'rt' => '05',
            'latitude' => -3.33,
            'longitude' => 114.59,
            'kategori_titik' => 'Rawan Kriminalitas',
        ]);

        $response->assertRedirect(route('usulans.index'));
        $this->assertDatabaseHas('usulans', [
            'rt' => '05',
            'kelurahan' => 'Pemurus Dalam',
            'user_id' => $rtUser->id,
            'status' => 'Diajukan',
        ]);
    }

    public function test_kelurahan_with_default_password_cannot_create_rt_user(): void
    {
        $kelurahanUser = User::factory()->kelurahan('Melayu')->withDefaultPassword()->create();

        $response = $this->actingAs($kelurahanUser)->post(route('rt-users.store'), [
            'name' => 'Ketua RT 01 Melayu',
            'email' => 'rt01.melayu@banjarmasinkota.go.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('profile.edit'));
        $response->assertSessionHas('warning');
        $this->assertDatabaseMissing('users', ['email' => 'rt01.melayu@banjarmasinkota.go.id']);
    }

    public function test_superadmin_keeps_rt_role_and_link_when_updating_rt_user(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $rtUser = User::factory()->rt($this->kelurahanUser)->create();

        $response = $this->actingAs($superadmin)->put(route('users.update', $rtUser), [
            'name' => 'Ketua RT Diperbarui',
            'email' => $rtUser->email,
            'role' => User::ROLE_RT,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $rtUser->id,
            'name' => 'Ketua RT Diperbarui',
            'role' => User::ROLE_RT,
            'kelurahan_user_id' => $this->kelurahanUser->id,
        ]);
    }

    public function test_superadmin_cannot_create_or_demote_rt_role_directly(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $rtUser = User::factory()->rt($this->kelurahanUser)->create();

        $this->actingAs($superadmin)->post(route('users.store'), [
            'name' => 'RT Tanpa Kelurahan',
            'email' => 'rtnoparent@banjarmasinkota.go.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_RT,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'rtnoparent@banjarmasinkota.go.id']);

        $this->actingAs($superadmin)->put(route('users.update', $rtUser), [
            'name' => $rtUser->name,
            'email' => $rtUser->email,
            'role' => User::ROLE_USER,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');
        $this->assertEquals(User::ROLE_RT, $rtUser->fresh()->role);
    }

    public function test_deleting_kelurahan_account_removes_its_rt_users(): void
    {
        $rtUser = User::factory()->rt($this->kelurahanUser)->create();

        $this->kelurahanUser->delete();

        $this->assertDatabaseMissing('users', ['id' => $rtUser->id]);
    }
}
