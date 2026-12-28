<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Superadmin\PatientsService;
use App\Models\PatientTreatmentPlan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Patients;
use App\Support\TreatmentDuration;
use Illuminate\Support\Facades\Hash;

class PatientsController extends Controller
{
    protected $patientsService;

    public function __construct(PatientsService $patientsService)
    {
        $this->patientsService = $patientsService;
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if($request->ajax()) {
            return $this->patientsService->getPatients($request);
        }
        $statusOptions = PatientTreatmentPlan::where('is_deleted', 0)
                        ->distinct()
                        ->pluck('status');
        $caseHolderOptions = PatientTreatmentPlan::where('is_deleted', 0)
                        ->distinct()
                        ->pluck('case_holder');
        $doctors =  DB::table('users as u')
            ->where(function ($query) {
                if(Auth::user()->role == 'rep') {
                    $query->where('u.registered_by', Auth::user()->id);
                }
            })
            ->select(
                'u.id',
                DB::raw("CONCAT(u.first_name, ' ', u.last_name) as user_full_name")
            )
            ->where('role', 'doctor')
            ->orderBy('user_full_name', 'asc')
            ->get();
        return view('superadmin.patients.index', compact('statusOptions', 'caseHolderOptions', 'doctors'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function changeExpiryDate(Request $request)
    {
        // ✅ Check password with logged-in user
        if (!Hash::check($request->password, Auth::user()->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect password'
            ], 422);
        }
        return $this->patientsService->changeExpiryDate($request);
    }

    /**
     * Fills in missing end dates only: saved dates may have been changed by hand.
     */
    public function updateExpiryDate()
    {
        $plans = PatientTreatmentPlan::from('p_treatment_plans as tp')
                ->join('patients as p', 'p.id', '=', 'tp.patient_id')
                ->where('p.is_deleted', 0)
                ->where('tp.status', 'Shipped')
                ->whereNotNull('tp.shipping_date_time')
                ->whereNull('tp.expiry_date')
                ->get(['tp.id', 'tp.shipping_date_time']);

        foreach ($plans as $plan) {
            PatientTreatmentPlan::where('id', $plan->id)->update([
                'expiry_date' => TreatmentDuration::recordShipment($plan->id, $plan->shipping_date_time),
            ]);
        }
    }

    public function changePatientStatus(Request $request)
    {
        // ✅ Check password with logged-in user
        if (!Hash::check($request->password, Auth::user()->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect password'
            ], 422);
        }
        return $this->patientsService->changePatientStatus($request);
    }
    public function changeCaseHolder(Request $request)
    {
        // ✅ Check password with logged-in user
        if (!Hash::check($request->password, Auth::user()->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect password'
            ], 422);
        }
        return $this->patientsService->changeCaseHolder($request);
    }

    public function changeTreatmentPlan(Request $request)
    {
        // ✅ Check password with logged-in user
        if (!Hash::check($request->password, Auth::user()->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect password'
            ], 422);
        }
        return $this->patientsService->changeTreatmentPlan($request);
    }

    public function caseHistoryViewdata(Request $request)
    {
        $getCaseHistory = $this->patientsService->getCaseHistoryData($request->data);
        $details =  view('superadmin.patients.caseHistoryViewdata', compact('getCaseHistory'));
        echo $details;
        exit;
    }

    public function caseHistory($patientsId)
    {
        $getCaseHistory = $this->patientsService->getCaseHistory($patientsId);
        return view('superadmin.patients.caseHistory', compact('getCaseHistory'));
    }
}
