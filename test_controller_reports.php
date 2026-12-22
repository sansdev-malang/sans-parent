<?php

use App\Http\Controllers\ReportCardController;
use App\Models\User;
use Illuminate\Http\Request;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$sulthon = DB::table('students')->where('nis', '26873005')->first();
$pivot = DB::table('parent_student')->where('student_id', $sulthon->id)->first();
$u = User::find($pivot->user_id);
$u->active_student_id = $sulthon->id;

echo "User: {$u->name} ({$u->email})\n";
echo "Active Student: {$sulthon->name} (NIS: {$sulthon->nis})\n";
echo "Classroom: {$sulthon->classroom}\n";

$request = Request::create('/reports', 'GET', [
    'semester' => 'PAS-1',
    'academic_year' => '2026/2027',
]);
$request->setUserResolver(function () use ($u) {
    return $u;
});

$controller = new ReportCardController;
$response = $controller->index($request);
$data = $response->toResponse($request)->getOriginalContent()->getData()['page']['props'];

echo "\n--- HASIL CONTROLLER RAPOR SULTHON (PAS-1) ---\n";
echo 'Semester: '.($data['semesterLabel'] ?? '')."\n";
echo 'Jumlah Rapor: '.count($data['reports'] ?? [])."\n\n";

foreach ($data['reports'] ?? [] as $idx => $r) {
    echo ($idx + 1).". {$r['title']}\n";
    echo "   Key: {$r['key']}\n";
    echo "   Rombel: {$r['classroom']}\n";
    echo "   Status: {$r['status_label']}\n";
}
