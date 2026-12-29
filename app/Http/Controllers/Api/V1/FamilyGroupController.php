<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FamilyGroup;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Family groups for the family discount (REQ-020). */
class FamilyGroupController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('members.view');

        return response()->json(['data' => FamilyGroup::with('members:id,family_group_id,member_number,first_name,last_name,leave_date')
            ->orderBy('name')->get()->map(fn ($g) => $this->values($g))]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('families.write');
        $group = FamilyGroup::create($request->validate(['name' => ['required', 'string', 'max:100']], [], ['name' => 'Name']));
        Audit::log('family.created', $group, ['name' => $group->name]);

        return response()->json(['data' => $this->values($group->load('members'))], 201);
    }

    public function update(Request $request, FamilyGroup $familyGroup): JsonResponse
    {
        $this->authorize('families.write');
        $familyGroup->update($request->validate(['name' => ['required', 'string', 'max:100']], [], ['name' => 'Name']));

        return response()->json(['data' => $this->values($familyGroup->load('members'))]);
    }

    public function destroy(FamilyGroup $familyGroup): JsonResponse
    {
        $this->authorize('families.write');
        Audit::log('family.deleted', $familyGroup, ['name' => $familyGroup->name]);
        $familyGroup->delete();

        return response()->json(null, 204);
    }

    private function values(FamilyGroup $g): array
    {
        return [
            'id' => $g->id,
            'name' => $g->name,
            'members' => $g->members->map(fn ($m) => [
                'id' => $m->id, 'member_number' => $m->member_number, 'name' => $m->fullName(), 'archived' => $m->isArchived(),
            ])->values(),
        ];
    }
}
