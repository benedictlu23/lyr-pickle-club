<?php

declare(strict_types=1);

namespace App\Http\Controllers\API\Admin;

use Illuminate\Http\Request;
use App\Models\CarouselSlide;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\API\Resources\CarouselSlideResource;

/**
 * Admin CRUD for the customer app home-screen carousel.
 */
class CarouselController extends Controller
{
    /**
     * GET /api/admin/carousel
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => CarouselSlideResource::collection(
                CarouselSlide::orderBy('sort_order')->get(),
            ),
        ]);
    }

    /**
     * POST /api/admin/carousel
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_path'  => ['nullable', 'string', 'max:500'],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('carousel', 'public');
        }

        $slide = CarouselSlide::create([
            'title'       => $data['title'],
            'description' => $data['description'] ?? null,
            'image_path'  => $data['image_path'] ?? 'assets/default-slide.jpg',
            'sort_order'  => $data['sort_order'] ?? 0,
            'is_active'   => $data['is_active'] ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Carousel slide created.',
            'data'    => new CarouselSlideResource($slide),
        ], 201);
    }

    /**
     * GET /api/admin/carousel/{carouselSlide}
     */
    public function show(CarouselSlide $carouselSlide): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => new CarouselSlideResource($carouselSlide),
        ]);
    }

    /**
     * PUT/PATCH /api/admin/carousel/{carouselSlide}
     */
    public function update(Request $request, CarouselSlide $carouselSlide): JsonResponse
    {
        $data = $request->validate([
            'title'       => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'sort_order'  => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'is_active'   => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('image')) {
            $existing = (string) $carouselSlide->image_path;

            if ($existing !== '' && Storage::disk('public')->exists($existing)) {
                Storage::disk('public')->delete($existing);
            }

            $data['image_path'] = $request->file('image')->store('carousel', 'public');
        }

        unset($data['image']);

        $carouselSlide->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Carousel slide updated.',
            'data'    => new CarouselSlideResource($carouselSlide),
        ]);
    }

    /**
     * DELETE /api/admin/carousel/{carouselSlide}
     */
    public function destroy(CarouselSlide $carouselSlide): JsonResponse
    {
        $existing = (string) $carouselSlide->image_path;

        if ($existing !== '' && Storage::disk('public')->exists($existing)) {
            Storage::disk('public')->delete($existing);
        }

        $carouselSlide->delete();

        return response()->json([
            'success' => true,
            'message' => 'Carousel slide deleted.',
        ]);
    }
}
