<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class OrderNoteController extends Controller
{
    public function index(Order $order): JsonResponse
    {
        $notes = $order->orderNotes()
            ->with('user:id,name,role')
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn (OrderNote $note) => [
                'id' => $note->id,
                'note' => $note->note,
                'user_name' => $note->user?->name ?: 'System',
                'created_at_human' => $note->created_at?->diffForHumans() ?: '',
                'created_at_formatted' => $note->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?: '',
            ]);

        return response()->json([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'notes' => $notes,
            'notes_count' => $notes->count(),
        ]);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
        ]);

        $note = $order->orderNotes()->create([
            'user_id' => Auth::id(),
            'note' => trim($validated['note']),
        ]);

        $note->load('user:id,name,role');

        return response()->json([
            'success' => true,
            'message' => 'Note added successfully.',
            'note' => [
                'id' => $note->id,
                'note' => $note->note,
                'user_name' => $note->user?->name ?: 'System',
                'created_at_human' => $note->created_at?->diffForHumans() ?: 'just now',
                'created_at_formatted' => $note->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?: '',
            ],
            'notes_count' => $order->orderNotes()->count(),
        ]);
    }
}
