<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Member;
use Illuminate\Http\Request;
use App\Http\Resources\BookResource;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Resources\MemberResource;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    /**
     * Menampilkan semua member beserta buku yang sedang dipinjam.
     * Method ini sudah LENGKAP - tidak perlu diubah.
     */
    public function index()
    {
        $members = Member::with('books')->paginate(10);
        return MemberResource::collection($members);
    }

    /**
     * Menampilkan satu member beserta buku yang sedang dipinjam.
     * Method ini sudah LENGKAP - tidak perlu diubah.
     * (Menggunakan Route Model Binding)
     */
    public function show(Member $member)
    {
        return new MemberResource($member->load('books'));
    }

    /**
     * Codelab 3: CRUD member (store, update, destroy) hanya untuk admin.
     * Route-nya dikunci di routes/api.php dengan middleware role:admin.
     */
    public function store(StoreMemberRequest $request)
    {
        $member = Member::create($request->validated());

        return (new MemberResource($member))->response()->setStatusCode(201);
    }

    public function update(StoreMemberRequest $request, Member $member)
    {
        $member->update($request->validated());

        return new MemberResource($member);
    }

    public function destroy(Member $member)
    {
        // Member yang masih meminjam buku tidak boleh dihapus (foreign key books.member_id)
        if ($member->books()->exists()) {
            return response()->json(['message' => 'Member masih meminjam buku'], 409);
        }

        $member->delete();

        return response()->json(['message' => 'Member berhasil dihapus']);
    }

    /**
     * TODO 4: Lengkapi method ini agar member dapat meminjam buku.
     *
     * Langkah yang perlu dilakukan:
     * 1. Ambil data Book berdasarkan book_id yang dikirim di request
     * 2. Pastikan Book tersebut is_available = true (masih bisa dipinjam)
     * 3. Update Book: set member_id sesuai $member->id, dan is_available jadi false
     * 4. Kembalikan response JSON konfirmasi peminjaman
     */
    public function borrowBook(Request $request, Member $member)
    {
        // Validasi input sederhana (sudah disediakan)
        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        // Transaksi + lockForUpdate() mencegah dua request meminjam buku yang sama
        // secara bersamaan (race condition, lihat Modul 4 bagian 4.4).
        return DB::transaction(function () use ($request, $member) {
            // cari Book berdasarkan $request->book_id (baris dikunci selama transaksi)
            $book = Book::where('id', $request->book_id)
                ->lockForUpdate()
                ->firstOrFail();

            // cek apakah buku masih tersedia (is_available)
            if (!$book->is_available) {
                return response()->json(['message' => 'Buku sedang dipinjam'], 409);
            }

            // update Book -> hubungkan ke member ini dan tandai tidak tersedia
            $book->update([
                'member_id' => $member->id,
                'is_available' => false,
            ]);

            return response()->json([
                'message' => 'Buku berhasil dipinjam',
                'data' => new BookResource($book->load('member')),
            ]);
        });
    }

    /**
     * TODO 5: Lengkapi method ini agar member dapat mengembalikan buku.
     *
     * Langkah yang perlu dilakukan:
     * 1. Pastikan Book yang dikembalikan memang milik Member ini
     * 2. Update Book: set member_id jadi null, dan is_available jadi true
     * 3. Kembalikan response JSON konfirmasi pengembalian
     */
    public function returnBook(Member $member, Book $book)
    {
        // cek apakah $book->member_id sama dengan $member->id
        if ((int) $book->member_id !== $member->id) {
            return response()->json([
                'message' => 'Buku ini tidak sedang dipinjam oleh member tersebut',
            ], 409);
        }

        // update Book -> lepaskan relasi dan tandai tersedia kembali
        $book->update([
            'member_id' => null,
            'is_available' => true,
        ]);

        return response()->json([
            'message' => 'Buku berhasil dikembalikan',
            'data' => new BookResource($book),
        ]);
    }
}
