<div>
    <!-- It is not the man who has too little, but the man who craves more, that is poor. - Seneca -->
    <table border="1">
        <tr>
            <td>No</td>
            <td>Konten</td>
            <td>aksi</td>
        </tr>
        @foreach ($posts as $post)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $post->konten }}</td>
                <td>
                    <form action="{{ route('posts.destroy', $post) }}" method="POST"
                        onsubmit="return confirm('Hapus data ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </table>
</div>
