@extends('layouts.app')

@section('title', 'Detail Booking Studio')
@section('page-title', 'Detail Booking Studio')

@section('content')
<div class="max-w-4xl mx-auto mb-10">
    <!-- Header Page Actions -->
    <div class="flex items-center justify-between mb-6 px-2">
        <div>
            <h2 class="text-2xl font-extrabold text-gray-900 dark:text-gray-50 tracking-tight">Detail Booking</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">Kode Booking: <span class="text-blue-600 dark:text-blue-400 font-bold">#{{ $booking->booking_code }}</span></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('booking.index') }}" class="btn btn-secondary px-4 py-2 rounded-xl text-xs font-bold shadow-sm">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>
            <a href="{{ route('booking.invoice', $booking) }}" target="_blank" class="btn btn-primary px-4 py-2 rounded-xl text-xs font-bold shadow-sm">
                <i class="fas fa-receipt mr-1"></i> Invoice
            </a>
        </div>
    </div>

    <!-- Main Container Card -->
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 shadow-md p-6">
        @include('booking.show_modal_content')

        <!-- Action Controls -->
        <div class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-700 flex flex-wrap justify-end gap-3">
            @if($booking->status !== 'completed' && $booking->status !== 'done')
                <a href="{{ route('booking.edit', $booking) }}" class="btn btn-secondary py-2 px-4 rounded-xl text-xs font-bold flex items-center gap-1">
                    <i class="fas fa-edit"></i> Edit
                </a>

                <form action="{{ route('booking.markAsDone', $booking) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn btn-success py-2 px-4 rounded-xl text-xs font-bold flex items-center gap-1" onclick="return confirm('Selesaikan booking ini?')">
                        <i class="fas fa-check"></i> Selesaikan
                    </button>
                </form>
            @endif

            <form action="{{ route('booking.destroy', $booking) }}" method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger py-2 px-4 rounded-xl text-xs font-bold flex items-center gap-1" onclick="return confirm('Apakah Anda yakin ingin menghapus booking ini?')">
                    <i class="fas fa-trash"></i> Hapus
                </button>
            </form>
        </div>
    </div>
</div>
@endsection