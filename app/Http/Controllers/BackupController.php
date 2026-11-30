<?php

namespace App\Http\Controllers;

use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class BackupController extends Controller
{
    public function __construct(private BackupService $backup) {}

    private function admin(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->active && $user->role === 'Super Admin',403);
        return $user;
    }

    public function index(Request $request)
    {
        $this->admin($request);
        return view('backup',['options'=>$this->backup->options(),'backups'=>DB::table('backup_logs')->orderByDesc('id')->paginate(15),'directory'=>config('kosbackup.directory')]);
    }

    public function store(Request $request)
    {
        $actor = $this->admin($request);
        try {
            $this->backup->make($actor->id,'manual');
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['backup'=>'Gagal menyimpan cadangan. Periksa direktori dan ruang penyimpanan server.']);
        }
        return back()->with('success','Cadangan berhasil disimpan.');
    }

    public function download(Request $request, int $id)
    {
        $this->admin($request);
        $file = DB::table('backup_logs')->where(['id'=>$id,'status'=>'Berhasil'])->first();
        abort_unless($file,404);
        $path = $this->backup->path($file->filename);
        abort_unless(is_file($path),404);
        return response()->download($path,$file->filename,['Content-Type'=>'application/octet-stream','Cache-Control'=>'no-store']);
    }

    public function schedule(Request $request)
    {
        $actor = $this->admin($request);
        $values = $request->validate(['frequency'=>'required|in:harian,mingguan','time'=>'required|date_format:H:i','retention'=>'required|integer|between:1,365','weekday'=>'required|integer|between:1,7']);
        DB::transaction(function () use ($values, $actor) {
            foreach($values as $key=>$value) DB::table('settings')->updateOrInsert(['key'=>'backup_'.$key],['value'=>(string)$value]);
            $this->backup->audit($actor->id,'Mengubah jadwal dan retensi cadangan');
        });
        return back()->with('success','Jadwal cadangan disimpan.');
    }

    public function restore(Request $request)
    {
        $actor = $this->admin($request);
        $request->validate(['archive'=>['required','file','max:65536'],'password'=>['required','string'],'confirm'=>['accepted']]);
        if (!Hash::check($request->string('password')->toString(), $actor->password)) return back()->withErrors(['password'=>'Kata sandi tidak sesuai.']);
        try {
            $this->backup->restore(file_get_contents($request->file('archive')->getRealPath()), $actor->id, $actor->email);
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['archive'=>'Pemulihan gagal. Pastikan arsip berasal dari instalasi ini, versinya sesuai, dan akun Anda aktif di dalamnya.']);
        }
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login')->with('success','Database dipulihkan. Silakan masuk kembali.');
    }
}
