<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File; 
use Illuminate\Support\Facades\Log;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $query = Post::orderBy('created_at', 'desc');
        if ($request->keyword) {
            $query->where('title', 'like', '%' . $request->keyword . '%');
        }
        if ($request->is_client) {
            $query->where('is_published', true);
        }
        return response()->json($query->get());
    }

    public function show($id)
    {
        $post = Post::findOrFail($id);
        return response()->json($post);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required',
            'image' => 'nullable|image|max:5120',
        ]);

        $data = $request->except('image');
        $data['slug'] = Str::slug($request->title);
        // Ép kiểu sang boolean (vì formData gửi string '1'/'0')
        $data['is_published'] = filter_var($request->input('is_published'), FILTER_VALIDATE_BOOLEAN);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            
            $destinationPath = public_path('uploads/posts');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }
            
            $file->move($destinationPath, $filename);
            $data['thumbnail'] = 'uploads/posts/' . $filename;
        }

        $post = Post::create($data);
        return response()->json(['message' => 'Thêm thành công', 'data' => $post], 201);
    }

    public function update(Request $request, $id)
    {
        $post = Post::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'image' => 'nullable|image|max:5120',
        ]);

        $data = $request->except('image');
        
        if ($request->title) {
            $data['slug'] = Str::slug($request->title);
        }
        
        if ($request->has('is_published')) {
            $data['is_published'] = filter_var($request->input('is_published'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($request->hasFile('image')) {
            // Xóa ảnh cũ
            if ($post->thumbnail && file_exists(public_path($post->thumbnail))) {
                unlink(public_path($post->thumbnail));
            }
            
            // Lưu ảnh mới
            $file = $request->file('image');
            $filename = time() . '_' . $file->getClientOriginalName();
            
            $destinationPath = public_path('uploads/posts');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }
            
            $file->move($destinationPath, $filename);
            $data['thumbnail'] = 'uploads/posts/' . $filename;
        }

        $post->update($data);
        return response()->json(['message' => 'Cập nhật thành công', 'data' => $post->fresh()]);
    }

    public function destroy($id)
    {
        $post = Post::findOrFail($id);
        
        if ($post->thumbnail && file_exists(public_path($post->thumbnail))) {
            unlink(public_path($post->thumbnail));
        }
        
        $post->delete();
        return response()->json(['message' => 'Đã xóa bài viết']);
    }
}