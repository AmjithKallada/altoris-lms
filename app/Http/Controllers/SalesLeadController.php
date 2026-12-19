<?php

namespace App\Http\Controllers;

use App\Models\{CompanyActivity, Package, SalesLead};
use App\Services\InstitutionOnboarding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesLeadController extends Controller
{
    public function contact()
    {
        return view('public.contact', ['content' => \App\Models\WebsiteContent::current(), 'seoTitle' => 'Contact us · ALTIORA',
            'seoDescription' => 'Contact the ALTIORA team about your institution or request a demo.', 'seoPath' => '/contact']);
    }

    public function submit(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:40', 'institution' => 'nullable|string|max:120',
            'message' => 'required|string|max:5000']);
        SalesLead::create($data + ['status' => 'new']);
        return redirect('/contact')->with('ok', 'Thank you. Your enquiry has been sent to our sales team.');
    }

    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:new,contacted,converted', 'page' => 'nullable|integer|min:1']);
        $status = $request->query('status');
        $leads = SalesLead::with(['converter', 'school'])->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();
        $packages = Package::where('active', true)->orderBy('name')->get();
        return view('company.leads', compact('leads', 'status', 'packages'));
    }

    public function contacted(SalesLead $lead)
    {
        SalesLead::whereKey($lead->id)->where('status', 'new')->update(['status' => 'contacted']);
        return back()->with('ok', 'Lead marked as contacted.');
    }

    public function convert(Request $request, SalesLead $lead)
    {
        $data = InstitutionOnboarding::validate($request);
        $request->validate(['password' => 'required|string|min:12|confirmed']);
        DB::transaction(function () use ($lead, $data) {
            $locked = SalesLead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'converted') throw ValidationException::withMessages(['lead' => 'This lead has already been converted.']);
            $school = InstitutionOnboarding::create($data);
            $locked->update(['status' => 'converted', 'school_id' => $school->id,
                'converted_by' => auth()->id(), 'converted_at' => now()]);
            CompanyActivity::log('lead.converted', 'Converted lead #'.$locked->id.' to '.$school->name, 'school', $school->id);
        });
        return redirect('/company/leads')->with('ok', 'Lead converted to an institution.');
    }
}
