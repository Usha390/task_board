<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;


class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::with('head')
            ->withCount(['employees', 'projects'])
            ->orderBy('name')
            ->get();

        return view('departments.index', compact('departments'));
    }

    public function create(): View
    {
        return view('departments.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Department::create($data);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department created successfully.');
    }

    public function edit(Department $department): View
    {
        $department->load('head');

        return view('departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('departments', 'name')->ignore($department->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $department->update($data);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department updated successfully.');
    }

     public function destroy(Department $department): RedirectResponse
    {
        // Project thakle delete kora jabe na (record rakhar jonno)
        $projects = $department->projects()->count();

        if ($projects > 0) {
            return redirect()
                ->route('departments.index')
                ->with('error', "'{$department->name}' has {$projects} project(s) on record, so it cannot be deleted.");
        }

        $name = $department->name;
        $people = $department->employees()->count();
        DB::transaction(function () use ($department) {
            // Head thakle take regular Employee banai
            User::where('department_id', $department->id)
                ->where('role', User::ROLE_HEAD)
                ->update(['role' => User::ROLE_EMPLOYEE]);

            // Department er shob manush ke department chhara kori
            User::where('department_id', $department->id)->update(['department_id' => null]);

            $department->delete();
        });

        $message = "Department '{$name}' was deleted.";

        if ($people > 0) {
            $message .= " {$people} " . ($people === 1 ? 'person has' : 'people have')
                . ' no department now. Assign a new department from the Employees page.';
        }

        return redirect()
            ->route('departments.index')
            ->with('success', $message);
    }
}