<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function index()
    {
        $books = Book::with('member')->paginate(10);
        return BookResource::collection($books);
    }

    // Route Model Binding: Laravel otomatis mencari Book berdasarkan ID di URL
    public function show(Book $book)
    {
        return new BookResource($book->load('member'));
    }

    // Codelab 4: menerima upload file (multipart/form-data)
    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('file_path')) {
            // simpan ke storage/app/public/books, yang dikembalikan adalah path-nya
            $data['file_path'] = $request->file('file_path')->store('books', 'public');
        } else {
            unset($data['file_path']);
        }

        $book = Book::create($data);

        return (new BookResource($book->refresh()))->response()->setStatusCode(201);
    }

    public function update(StoreBookRequest $request, Book $book)
    {
        $data = $request->validated();

        if ($request->hasFile('file_path')) {
            // hapus file lama supaya tidak menumpuk, lalu simpan yang baru
            if ($book->file_path) {
                Storage::disk('public')->delete($book->file_path);
            }
            $data['file_path'] = $request->file('file_path')->store('books', 'public');
        } else {
            unset($data['file_path']); // tidak ada file baru: path lama dibiarkan
        }

        $book->update($data);

        return new BookResource($book->refresh());
    }

    public function destroy(Book $book)
    {
        if ($book->file_path) {
            Storage::disk('public')->delete($book->file_path);
        }

        $book->delete();

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }
}
