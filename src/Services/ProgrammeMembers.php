<?php

namespace BlueprintManager\Services;

use BlueprintManager\Models\ProgrammeAccess;
use Illuminate\Support\Facades\DB;

/**
 * Who is named on which programme, as a SeAT account or through a SeAT role.
 * SeAT's own tables are only read.
 */
class ProgrammeMembers
{
    /**
     * Corporations whose programme names this account, or one of its roles.
     *
     * @return array{manager: int[], viewer: int[]}
     */
    public function corporationsOf(int $userId): array
    {
        $roleIds = DB::table('role_user')->where('user_id', $userId)->pluck('role_id')->all();

        $rows = DB::table('blueprint_programme_access')
            ->join('blueprint_programmes', 'blueprint_programmes.id', '=', 'blueprint_programme_access.programme_id')
            ->where(function ($named) use ($userId, $roleIds) {
                $named->where(fn ($user) => $user->where('subject_type', ProgrammeAccess::USER)->where('subject_id', $userId))
                    ->orWhere(fn ($role) => $role->where('subject_type', ProgrammeAccess::ROLE)->whereIn('subject_id', $roleIds));
            })
            ->get(['blueprint_programme_access.access', 'blueprint_programmes.corporation_id']);

        $of = fn ($access) => $rows->where('access', $access)->pluck('corporation_id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        return ['manager' => $of(ProgrammeAccess::MANAGER), 'viewer' => $of(ProgrammeAccess::VIEWER)];
    }

    /**
     * Everyone named on a programme, with a name to show.
     */
    public function named(int $programmeId): array
    {
        $rows = ProgrammeAccess::where('programme_id', $programmeId)->orderBy('access')->orderBy('id')->get();
        $accounts = $this->accountNames($rows->where('subject_type', ProgrammeAccess::USER)->pluck('subject_id')->all());
        $roles = DB::table('roles')->whereIn('id', $rows->where('subject_type', ProgrammeAccess::ROLE)->pluck('subject_id'))->pluck('title', 'id');

        return $rows->map(function ($row) use ($accounts, $roles) {
            $name = ($row->subject_type === ProgrammeAccess::ROLE ? $roles : $accounts)[$row->subject_id] ?? null;

            return [
                'id' => (int) $row->id,
                'access' => $row->access,
                'subject_type' => $row->subject_type,
                'name' => $name ?? '#' . $row->subject_id,
                'missing' => $name === null,
            ];
        })->all();
    }

    /**
     * @return array<int, string> Account => its main character's name
     */
    public function accountNames(array $userIds): array
    {
        return DB::table('users')
            ->leftJoin('character_infos', 'character_infos.character_id', '=', 'users.main_character_id')
            ->whereIn('users.id', $userIds)
            ->get(['users.id', 'users.name', 'character_infos.name as main_name'])
            ->mapWithKeys(fn ($user) => [(int) $user->id => (string) ($user->main_name ?: $user->name)])
            ->all();
    }

    /**
     * Accounts with a character by this name, shown by their main, and roles.
     */
    public function search(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $like = '%' . addcslashes($term, '\\%_') . '%';

        $userIds = DB::table('refresh_tokens')
            ->join('character_infos', 'character_infos.character_id', '=', 'refresh_tokens.character_id')
            ->whereNull('refresh_tokens.deleted_at')
            ->where('character_infos.name', 'like', $like)
            ->distinct()
            ->limit(20)
            ->pluck('refresh_tokens.user_id')
            ->all();

        $found = [];

        foreach ($this->accountNames($userIds) as $id => $name) {
            $found[] = ['type' => ProgrammeAccess::USER, 'id' => $id, 'name' => $name];
        }

        foreach (DB::table('roles')->where('title', 'like', $like)->orderBy('title')->limit(10)->pluck('title', 'id') as $id => $title) {
            $found[] = ['type' => ProgrammeAccess::ROLE, 'id' => (int) $id, 'name' => (string) $title];
        }

        return $found;
    }
}
