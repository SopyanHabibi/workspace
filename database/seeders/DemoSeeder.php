<?php

namespace Database\Seeders;

use App\Models\FocusSession;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => 'demo@workspace.test']);
        $user->forceFill([
            'name'              => 'Demo User',
            'username'          => 'demo',
            'password'          => 'password',
            'email_verified_at' => now(),
        ])->save();

        // Reset data demo supaya seeder aman dijalankan berulang
        $user->activityLogs()->delete();
        FocusSession::where('user_id', $user->id)->delete();
        $user->workspaces()->delete();

        $workspace = $user->workspaces()->create(['name' => 'My Workspace']);

        // ---------- Projects ----------
        $web = $workspace->projects()->create([
            'name'        => 'Aplikasi WorkSpace',
            'description' => 'Tugas akhir mata kuliah pemrograman web',
            'status'      => 'active',
            'due_date'    => now()->addDays(14),
        ]);

        $riset = $workspace->projects()->create([
            'name'        => 'Laporan Riset Media Sosial',
            'description' => 'Pengaruh media sosial terhadap produktivitas mahasiswa',
            'status'      => 'active',
            'due_date'    => now()->addDays(10),
        ]);

        $selesai = $workspace->projects()->create([
            'name'        => 'Presentasi Kelompok',
            'description' => 'Presentasi tengah semester',
            'status'      => 'completed',
            'due_date'    => now()->subDays(7),
        ]);

        $personal = $workspace->projects()->create([
            'name'        => 'Personal',
            'description' => 'Personal notes',
            'status'      => 'active',
        ]);

        // ---------- Tasks ----------
        $makeTask = fn ($project, $title, $status, $importance, $due, $desc = null) => $project->tasks()->create([
            'title'        => $title,
            'description'  => $desc,
            'status'       => $status,
            'importance'   => $importance,
            'due_at'       => $due,
            'completed_at' => $status === 'done' ? now()->subDay() : null,
        ]);

        $t1 = $makeTask($web, 'Perbaiki bug preview gambar', 'in_progress', 3, now()->subDay(), 'Preview foto belum tampil di halaman Documents.');
        $t2 = $makeTask($web, 'Siapkan data demo', 'todo', 3, now()->addDay());
        $t3 = $makeTask($web, 'Tulis bab implementasi laporan', 'todo', 2, now()->addDays(3));
        $makeTask($web, 'Uji Black Box Testing', 'todo', 2, now()->addDays(7));
        $makeTask($web, 'Desain database', 'done', 2, now()->subDays(5));
        $makeTask($web, 'Implementasi Dashboard', 'done', 3, now()->subDays(3));

        $makeTask($riset, 'Cari 5 jurnal referensi', 'in_progress', 2, now()->addDays(2));
        $makeTask($riset, 'Susun kuesioner', 'todo', 1, now()->addDays(5));
        $makeTask($riset, 'Olah hasil survei', 'todo', 3, now()->addDays(9));

        $makeTask($selesai, 'Buat slide presentasi', 'done', 2, now()->subDays(9));
        $makeTask($selesai, 'Latihan presentasi', 'done', 2, now()->subDays(8));

        // ---------- Checklist ----------
        $t1->checklistItems()->create(['title' => 'Cek MIME type file foto', 'is_done' => true]);
        $t1->checklistItems()->create(['title' => 'Cek response preview-file', 'is_done' => false]);
        $t1->checklistItems()->create(['title' => 'Tes dengan PNG dan JPEG', 'is_done' => false]);

        // ---------- Notes ----------
        $web->notes()->create([
            'title'     => 'Arsitektur WorkSpace',
            'type'      => 'project',
            'is_pinned' => true,
            'content'   => "Laravel sebagai backend, Vue 3 + Inertia sebagai frontend.\nRelasi utama: Workspace > Project > Task/Note/Document.",
        ]);

        $web->notes()->create([
            'title'   => 'Catatan debugging preview',
            'type'    => 'task',
            'task_id' => $t1->id,
            'content' => 'Foto tersimpan dengan benar, tapi respons preview perlu dicek lagi.',
        ]);

        $riset->notes()->create([
            'title'   => 'Ide kerangka laporan',
            'type'    => 'project',
            'content' => "Bab 1 Pendahuluan\nBab 2 Tinjauan Pustaka\nBab 3 Metodologi",
        ]);

        $personal->notes()->create([
            'title'   => 'Ide pengembangan lanjutan',
            'type'    => 'personal',
            'content' => 'Work Inbox, workflow stages, dan AI planning.',
        ]);

        // ---------- Events ----------
        $web->events()->create([
            'title'     => 'Presentasi tugas akhir',
            'starts_at' => now()->addDays(14)->setTime(9, 0),
            'ends_at'   => now()->addDays(14)->setTime(11, 0),
        ]);

        $web->events()->create([
            'title'     => 'Bimbingan dosen',
            'starts_at' => now()->addDays(3)->setTime(13, 0),
            'ends_at'   => now()->addDays(3)->setTime(14, 0),
        ]);

        // ---------- Dokumen (file teks supaya bisa di-preview) ----------
        $path = 'documents/' . Str::uuid() . '.txt';
        Storage::disk('local')->put($path, "Catatan demo WorkSpace\n\nIni file contoh untuk menguji fitur preview dokumen.");

        $web->documents()->create([
            'name'          => (string) Str::uuid(),
            'original_name' => 'catatan-demo.txt',
            'path'          => $path,
            'mime_type'     => 'text/plain',
            'size'          => Storage::disk('local')->size($path),
            'category'      => 'report',
            'task_id'       => $t1->id,
        ]);

        // ---------- Focus sessions ----------
        foreach ([[$t1, 25], [$t1, 25], [$t3, 50]] as [$task, $minutes]) {
            FocusSession::create([
                'user_id' => $user->id,
                'task_id' => $task->id,
                'minutes' => $minutes,
            ]);
        }

        // ---------- Activity log ----------
        $logs = [
            ['created',   "Membuat proyek \"Aplikasi WorkSpace\""],
            ['created',   "Membuat tugas \"Siapkan data demo\" di proyek \"Aplikasi WorkSpace\""],
            ['completed', "Menyelesaikan tugas \"Implementasi Dashboard\""],
            ['focused',   "Fokus 25 menit pada tugas \"Perbaiki bug preview gambar\""],
            ['uploaded',  "Mengunggah dokumen \"catatan-demo.txt\" ke proyek \"Aplikasi WorkSpace\""],
        ];

        foreach ($logs as [$action, $description]) {
            $user->activityLogs()->create([
                'action'       => $action,
                'subject_type' => \App\Models\Project::class,
                'subject_id'   => $web->id,
                'description'  => $description,
            ]);
        }
    }
}