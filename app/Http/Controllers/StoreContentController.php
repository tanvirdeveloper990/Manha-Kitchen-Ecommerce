<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\SiteSetting;
use App\Services\MediaLibrary;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StoreContentController extends Controller
{
    private function authorizeAccess(Request $request, string $permission): void
    {
        abort_unless($request->user()->hasPermission($permission), 403);
    }

    private function deleteUpload(?string $url, MediaLibrary $library): void
    {
        if ($url) {
            $library->deleteIfUnused($url);
        }
    }

    public function banners(Request $request)
    {
        $this->authorizeAccess($request, 'banners.manage');

        return Inertia::render('Banners', ['banners' => Banner::orderBy('serial')->orderBy('id')->get()]);
    }

    public function saveBanner(Request $request, MediaLibrary $library, ?Banner $banner = null)
    {
        $this->authorizeAccess($request, 'banners.manage');
        $data = $request->validate([
            'serial' => 'required|integer|min:0|max:999999',
            'image' => [$banner?->exists ? 'nullable' : 'required_without:image_path', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'image_path' => [$banner?->exists ? 'nullable' : 'required_without:image', 'nullable', 'string', 'max:2048'],
        ]);
        $banner ??= new Banner;
        $old = $banner->image;
        $newlyUploaded = null;
        $banner->serial = $data['serial'];
        if ($request->hasFile('image')) {
            $asset = $library->store($request->file('image'), $request->user()->id);
            $banner->image = '/storage/'.$asset->path;
            $newlyUploaded = $banner->image;
        } elseif ($request->filled('image_path')) {
            $banner->image = $library->selectedImage($request->input('image_path'));
        }
        try {
            $banner->save();
        } catch (\Throwable $exception) {
            if ($newlyUploaded) {
                $library->deleteIfUnused($newlyUploaded);
            }
            throw $exception;
        }
        if ($old !== $banner->image) {
            $this->deleteUpload($old, $library);
        }

        return back()->with('success', 'Banner saved successfully.');
    }

    public function deleteBanner(Request $request, Banner $banner, MediaLibrary $library)
    {
        $this->authorizeAccess($request, 'banners.manage');
        $old = $banner->image;
        $banner->delete();
        $this->deleteUpload($old, $library);

        return back()->with('success', 'Banner deleted successfully.');
    }

    public function settings(Request $request)
    {
        $this->authorizeAccess($request, 'settings.manage');

        return Inertia::render('Settings', ['settings' => SiteSetting::current()]);
    }

    public function saveSettings(Request $request, MediaLibrary $library)
    {
        $this->authorizeAccess($request, 'settings.manage');
        $rules = ['company_name' => 'required|string|max:150', 'address' => 'nullable|string|max:1000',
            'copyright' => 'nullable|string|max:300', 'marquee' => 'nullable|string|max:1000',
            'invoice_note' => 'nullable|string|max:300', 'invoice_terms' => 'nullable|string|max:2000'];
        $rules['gtm_container_id'] = ['nullable', 'string', 'regex:/^GTM-[A-Z0-9]{4,20}$/'];
        foreach (['phone_one', 'phone_two', 'whatsapp'] as $key) {
            $rules[$key] = ['nullable', 'string', 'max:30', 'regex:/^[+0-9()\s.\-]+$/'];
        }
        foreach (['email_one', 'email_two'] as $key) {
            $rules[$key] = 'nullable|email|max:255';
        }
        foreach (['maps', 'website', 'facebook', 'messenger', 'instagram', 'youtube', 'tiktok'] as $key) {
            $rules[$key] = 'nullable|url:http,https|max:2048';
        }
        foreach (['header_logo', 'footer_logo', 'favicon', 'shop_image'] as $key) {
            $rules[$key] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240';
            $rules[$key.'_path'] = 'nullable|string|max:2048';
            $rules['remove_'.$key] = 'sometimes|boolean';
        }
        $data = $request->validate($rules);
        $current = SiteSetting::current();
        $newFiles = [];
        try {
            foreach (['header_logo', 'footer_logo', 'favicon', 'shop_image'] as $key) {
                unset($data['remove_'.$key]);
                unset($data[$key.'_path']);
                if ($request->hasFile($key)) {
                    $asset = $library->store($request->file($key), $request->user()->id);
                    $data[$key] = '/storage/'.$asset->path;
                    $newFiles[] = $data[$key];
                } elseif ($request->filled($key.'_path')) {
                    $data[$key] = $library->selectedImage($request->input($key.'_path'));
                } elseif ($request->boolean('remove_'.$key)) {
                    $data[$key] = null;
                } else {
                    $data[$key] = $current[$key] ?? null;
                }
            }
            SiteSetting::updateOrCreate(['id' => 1], ['data' => array_merge($current, $data)]);
        } catch (\Throwable $exception) {
            foreach ($newFiles as $file) {
                $library->deleteIfUnused($file);
            }
            throw $exception;
        }
        // Keep previous branding in Media for reuse; deletion is explicit in Media.

        return back()->with('success', 'Company settings updated successfully.');
    }
}
