<?php
use App\Models\Patients;
use App\Http\Services\NemoTechService;
use App\Models\PatientTreatmentPlan;
use App\Support\TreatmentDuration;
use App\Http\Controllers\Doctor\MovixtechController;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

function checkForRequestNewPlan($patientId)
{
    $endDate = TreatmentDuration::currentEndDate($patientId);

    return $endDate !== null && $endDate >= date('Y-m-d');
}

function checkForRequestNewPlanExpriyDate($patientId)
{
    $endDate = TreatmentDuration::currentEndDate($patientId);

    return $endDate !== null ? date_formate($endDate) : null;
}

function date_formate($date)
{
    return date("d.m.Y", strtotime($date));
}

function getPatientTreatmentPlanStatus($status)
{
    $statusMap = [
        'In Progress' => 'badge-soft-primary',
        'Production' => 'badge-soft-success',
        'Waiting Staff Review' => 'badge-soft-warning',
        'Waiting Lab Review' => 'badge-soft-warning',
        "Waiting Dr's Review" => 'badge-soft-warning',
        "Waiting for Review from Advisor" => 'badge-soft-warning',
        'Treatment Plan Completed' => 'badge-soft-info',
        'Shipped' => 'badge-soft-info',
        'Cancelled By Lab' => 'badge-soft-warning',
        'Cancelled' => 'badge-soft-danger',
        'Pending' => 'badge-soft-secondary',
    ];

    return $statusMap[$status] ?? 'badge-soft-secondary';
}

function checkFileisStlOrNot($fileName){
    // Get the file extension
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    // Check if it's .stl
    if ($extension === 'stl') {
        return true;
    }

    return false;
}

function getSimseToken($firstName,$lastName,$dob,$userId){
    $nemoService = new NemoTechService($firstName,$lastName,$dob,$userId);
    $simseToken = $nemoService->basicCentrePreAuth();
    return $simseToken;
}


// Safely explode values
function arr($value) {
return !empty($value) ? explode(',', $value) : [];
}
// Check if tooth is selected
function isSelected($tooth, $arrays) {
    foreach ($arrays as $arr) {
        if (in_array($tooth, $arr)) return true;
    }
    return false;
}

if (!function_exists('createMovixLinkUrl')) {
    function createMovixLinkUrl($p_treatment_plans_id, $caseId, $caseType = 'primary')
    {
        // ✅ Find record
        $case = PatientTreatmentPlan::where('id', $p_treatment_plans_id)->first();
        $controller = new MovixtechController();
        $getViewerLink = $controller->getViewerLink($caseId);
        // dd($getViewerLink);
        if($caseType == 'optional'){
            $updateData['optional_scan_movix_link'] = $getViewerLink['url'];
            $updateData['optional_scan_movix_link_expires_at'] = Carbon::parse($getViewerLink['expires_at']);
        }

        if($caseType == 'primary'){
            $updateData['primary_movix_link'] = $getViewerLink['url'];
            $updateData['primary_movix_link_expires_at'] = Carbon::parse($getViewerLink['expires_at']);
        }
        $case->update($updateData);
        return $getViewerLink;
    }
}

if (!function_exists('resetMovixScanData')) {
    /**
     * Clear the Movix viewer link/status for the scan set that one of $columns belongs to.
     * The case overview shows the stored Movix link instead of the raw STL files, so it
     * must be dropped whenever the scan files change, or the overview keeps showing the old scan.
     */
    function resetMovixScanData($treatment_plan_id, $columns)
    {
        $columns = (array) $columns;
        $updateData = [];

        if (array_intersect($columns, ['fl_upper_arch', 'fl_lower_arch'])) {
            $updateData += [
                'primary_case_id' => null,
                'primary_case_movix_status' => null,
                'primary_note' => null,
                'primary_movix_note' => null,
                'primary_movix_link' => null,
                'primary_movix_link_expires_at' => null,
                'primary_movixtech_status' => null,
            ];
        }

        if (array_intersect($columns, ['optional_fl_upper_arch', 'optional_fl_lower_arch'])) {
            $updateData += [
                'optional_scan_case_id' => null,
                'optional_scan_case_movix_status' => null,
                'optional_scan_note' => null,
                'optional_scan_movix_note' => null,
                'optional_scan_movix_link' => null,
                'optional_scan_movix_link_expires_at' => null,
                'optional_movixtech_status' => null,
            ];
        }

        if (!empty($updateData)) {
            DB::table('p_treatment_plans')->where('id', $treatment_plan_id)->update($updateData);
        }
    }
}

if (!function_exists('uploadWebpImage')) {
    function uploadWebpImage($file, $uploadPath, $fileName = null)
    {
        if (!$file) {
            return null;
        }
        $uploadPath = rtrim($uploadPath, '/');
        $manager = new \Intervention\Image\ImageManager(
            new \Intervention\Image\Drivers\Gd\Driver()
        );

        $image = $manager->read($file);
        if ($fileName == null) {
            $fileName = time() . rand(100, 999) . '.webp';
        }

        // create folder if not exists
        if (!file_exists($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $fullPath = $uploadPath . '/' . $fileName;

        file_put_contents($fullPath, (string) $image->toWebp(70));

        return $fileName;
    }
}
?>
