<?php

namespace App\Http\Controllers;

use App\Enums\ActiveStatus;
use App\Models\School;
use App\Models\SchoolImageGallery;
use App\Services\ImageWebpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SchoolImageGalleryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['school_id' => 'required|exists:schools,id']);

        // [SK-SEC-013 | 2026-12-19] School-admin sirf apne school ki images dekh sakta hai (SchoolPolicy)
        $school = School::findOrFail($request->school_id);
        Gate::authorize('update', $school);

        $images = SchoolImageGallery::where('school_id', $school->id)
            ->where('status', ActiveStatus::Active)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'images' => $images
        ]);
    }

    public function store(Request $request, ImageWebpService $imageWebp)
    {
        // [SK-SEC-013 | 2026-12-19] try/catch se PEHLE: doosre school ya null school_id par 403 (pehle null par findOrFail 500 deta tha)
        $request->validate(['school_id' => 'required|exists:schools,id']);
        $school = School::findOrFail($request->school_id);
        Gate::authorize('update', $school);

        $request->validate([
            'image_name' => 'required|string|max:255',
            'image_file' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048'
        ]);

        try {
            $schoolId = $school->id;
            $imageFile = $request->file('image_file');

            $folderName = Str::slug($school->name, '-');

            $imagePath = $imageWebp->putUploadedAsWebp('website', "school/{$folderName}/gallery", $imageFile);
            $uniqueName = basename($imagePath);

            $image = SchoolImageGallery::create([
                'school_id' => $schoolId,
                'image_path' => $imagePath,
                'image_name' => $request->image_name,
                'image_unique_name' => $uniqueName,
                'status' => 'active'
            ]);



            return response()->json([
                'success' => true,
                'message' => 'Image uploaded successfully',
                'image' => $image
            ]);
        } catch (\Exception $e) {

            // [SK-SEC-013 | 2026-12-19] Exception ka matn user ko nahi dikhana, sirf log mein
            Log::error('SchoolImageGallery store failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to upload image'
            ], 500);
        }
    }


    public function show(SchoolImageGallery $schoolImageGallery)
    {
        // [SK-SEC-013 | 2026-12-19] Policy
        Gate::authorize('view', $schoolImageGallery);

        return response()->json([
            'success' => true,
            'image' => $schoolImageGallery
        ]);
    }

    public function update(Request $request, SchoolImageGallery $schoolImageGallery)
    {
        // [SK-SEC-013 | 2026-12-19] Policy, validate se pehle
        Gate::authorize('update', $schoolImageGallery);

        $request->validate([
            'image_name' => 'required|string|max:255',
            'status' => 'required|in:active,inactive'
        ]);

        try {


            $schoolImageGallery->update([
                'image_name' => $request->image_name,
                'status' => $request->status
            ]);



            return response()->json([
                'success' => true,
                'message' => 'Image updated successfully',
                'image' => $schoolImageGallery
            ]);
        } catch (\Exception $e) {

            Log::error('SchoolImageGallery update failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update image'
            ], 500);
        }
    }

    public function destroy(SchoolImageGallery $schoolImageGallery)
    {
        // [SK-SEC-013 | 2026-12-19] Policy, try/catch se pehle (403 ke liye)
        Gate::authorize('delete', $schoolImageGallery);

        try {


            $rel = (string) $schoolImageGallery->image_path;
            if (str_starts_with($rel, 'website/')) {
                $rel = substr($rel, strlen('website/'));
            }
            if ($rel !== '' && Storage::disk('website')->exists($rel)) {
                Storage::disk('website')->delete($rel);
            } elseif (file_exists(public_path($schoolImageGallery->image_path))) {
                unlink(public_path($schoolImageGallery->image_path));
            }

            // Delete database record
            $schoolImageGallery->delete();



            return response()->json([
                'success' => true,
                'message' => 'Image deleted successfully'
            ]);
        } catch (\Exception $e) {

            Log::error('SchoolImageGallery destroy failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete image'
            ], 500);
        }
    }
}
