<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\Navigation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShellController extends Controller
{
    public function placeholder(Request $request, string $workspace, string $title, ?string $description = null): View
    {
        return view('shell.placeholder', [
            'workspace' => Navigation::workspaceFromRoute($request->route()?->getName()) ?? $workspace,
            'title' => $title,
            'description' => $description ?? 'This screen will be connected here next.',
        ]);
    }

    public function portalHome(): View
    {
        return view('portal.home', [
            'workspace' => 'PORTAL',
        ]);
    }

    public function showCustomer(Customer $customer): View
    {
        $this->authorize('view', $customer);

        $user = auth()->user();
        $workspace = Navigation::isPortalUser($user) ? 'CRM' : 'CRM';

        return view('customers.show', [
            'workspace' => $workspace,
            'customer' => $customer,
        ]);
    }
}
