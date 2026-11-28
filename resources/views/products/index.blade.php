<div>
    Product
    <table>
        <tr>
            <td>No</td>
            <td>Nama</td>
        </tr>
        @foreach ($products as $product)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $product->name }}</td>
            </tr>
        @endforeach
    </table>
</div>
