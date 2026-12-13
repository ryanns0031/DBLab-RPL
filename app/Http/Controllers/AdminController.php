<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private function definition($kind)
    {
        return match ($kind) {
            'users' => [User::class, 'Manage Users', ['name' => 'Name', 'email' => 'Google Email', 'role' => 'Role', 'status' => 'Status', 'nis' => 'NIS', 'nip' => 'NIP', 'class_id' => 'Class']],
            'classes' => [SchoolClass::class, 'Manage Classes', ['name' => 'Class name', 'level' => 'Grade', 'academic_year_id' => 'Academic year', 'status' => 'Status']],
            'years' => [AcademicYear::class, 'Academic Years', ['name' => 'Academic year', 'semester' => 'Semester', 'active' => 'Active']],default => abort(404)
        };
    }

    public function index(Request $r, string $kind)
    {
        [$model,$title,$fields] = $this->definition($kind);
        $q = $model::query();
        if ($r->filled('q')) {
            $q->where('name', 'like', '%'.$r->string('q').'%');
        }if ($kind === 'users') {
            if ($r->filled('role')) {
                $q->where('role', $r->role);
            }if ($r->filled('class_id')) {
                $q->where('class_id', $r->class_id);
            }
        } $rows = $q->latest()->paginate(15)->withQueryString();
        $edit = $r->filled('edit') ? $model::findOrFail($r->integer('edit')) : null;

        return view('admin.manage', compact('kind', 'title', 'fields', 'rows', 'edit') + ['classes' => SchoolClass::all(), 'years' => AcademicYear::all()]);
    }

    public function save(Request $r, string $kind, ?int $id = null)
    {
        [$model] = $this->definition($kind);
        $item = $id ? $model::findOrFail($id) : new $model;
        $rules = match ($kind) {
            'users' => ['name' => 'required|string|max:120', 'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($id)], 'password' => $id ? 'nullable|string|min:8' : 'required|string|min:8', 'role' => 'required|in:admin,guru,siswa', 'status' => 'required|in:aktif,nonaktif', 'nis' => ['nullable', 'required_if:role,siswa', 'string', 'max:50', Rule::unique('users')->ignore($id)], 'nip' => 'nullable|string|max:50', 'class_id' => 'nullable|required_if:role,siswa|exists:classes,id'],
            'classes' => ['name' => ['required', 'string', 'max:80', Rule::unique('classes')->ignore($id)], 'level' => 'required|in:X,XI,XII', 'academic_year_id' => 'required|exists:academic_years,id', 'status' => 'required|in:aktif,nonaktif'],
            'years' => ['name' => ['required', 'regex:/^\d{4}\/\d{4}$/', Rule::unique('academic_years')->ignore($id)], 'semester' => 'required|in:Ganjil,Genap', 'active' => 'required|boolean']
        };
        if ($kind === 'users') {
            $r->merge(['email' => strtolower($r->input('email', ''))]);
        }$data = $r->validate($rules);
        if ($kind === 'users') {
            if (! empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }
        }
        if ($kind === 'users' && $item->exists && $item->role !== $data['role']) {
            return back()->withErrors(['role' => 'The role of an existing account cannot be changed. Create a separate account for a different role.']);
        }
        if ($kind === 'users' && $id === auth()->id() && ($data['role'] !== 'admin' || $data['status'] !== 'aktif')) {
            return back()->withErrors(['status' => 'The currently signed-in admin account must remain active.']);
        }
        DB::transaction(function () use ($data, $kind, $item) {
            if ($kind === 'years' && $data['active']) {
                AcademicYear::query()->update(['active' => false]);
            }
            if ($kind === 'users') {
                if ($item->exists && $item->email !== $data['email']) {
                    $item->google_id = null;
                }if ($data['role'] !== 'siswa') {
                    $data['class_id'] = null;
                    $data['nis'] = null;
                }
            }
            $item->fill($data)->save();
            if ($kind === 'users') {
                DB::table('class_students')->where('student_id', $item->id)->delete();
                if ($item->class_id) {
                    DB::table('class_students')->insert(['student_id' => $item->id, 'class_id' => $item->class_id, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            Audit::log('Saved '.$kind.' record: '.$item->name);
        });

        return redirect('/admin/'.$kind)->with('success', $kind === 'users' ? 'User saved successfully. Sign in using '.$item->email.' and the password you set.' : 'Record saved successfully.');
    }

    public function delete(string $kind, int $id)
    {
        [$model] = $this->definition($kind);
        $item = $model::findOrFail($id);
        if ($kind === 'users') {
            abort_if($id === auth()->id(), 422, 'You cannot delete your own account.');
        }if ($kind === 'classes' && $item->students()->exists()) {
            return back()->withErrors(['delete' => 'Reassign or remove students before deleting this class.']);
        }try {
            $item->delete();
            Audit::log('Deleted '.$kind.' record: '.$item->name);
        } catch (QueryException $e) {
            return back()->withErrors(['delete' => 'Record is still in use. Deactivate it or remove related items first.']);
        }

return back()->with('success', 'Record deleted successfully.');
    }

    public function assignments()
    {
        return view('admin.assignments', ['teachers' => User::where('role', 'guru')->get(), 'classes' => SchoolClass::with('teachers')->get()]);
    }

    public function assign(Request $r)
    {
        $d = $r->validate(['teacher_id' => ['required', Rule::exists('users', 'id')->where('role', 'guru')], 'class_id' => 'required|exists:classes,id']);
        $c = SchoolClass::findOrFail($d['class_id']);
        $r->boolean('remove') ? $c->teachers()->detach($d['teacher_id']) : $c->teachers()->syncWithoutDetaching([$d['teacher_id']]);
        Audit::log('Updated teacher assignment: '.$c->name);

        return back()->with('success', 'Teacher assignment updated.');
    }

    public function logs()
    {
        return view('admin.logs', ['logs' => ActivityLog::with('user')->latest()->paginate(30)]);
    }
}
