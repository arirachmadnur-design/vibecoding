@php
    $navUser = Auth::user();
    $isAdmin = $navUser && $navUser->role === 'admin';
    $prefix = $idPrefix ?? 'd';
    $routeIs = fn (...$patterns) => request()->routeIs(...$patterns);

    $masterActive = $routeIs('kategori.*', 'barang.*', 'supplier.*');
    $inventarisActive = $routeIs('barang-masuk.*', 'penyesuaian-stok.*', 'mutasi-stok.*');
    $transaksiActive = $routeIs('kasir.*', 'transaksi.*', 'log-checkout-gagal.*');
    $pengaturanActive = $routeIs('pengaturan.*');
@endphp

<ul class="sk-nav">
    <li class="sk-nav-item">
        <a href="{{ route('dashboard') }}"
           class="sk-nav-link {{ $routeIs('dashboard') ? 'active' : '' }}"
           title="Dashboard">
            <i class="bi bi-speedometer2 sk-nav-icon"></i><span>Dashboard</span>
        </a>
    </li>

    @if ($isAdmin)
        <li class="sk-nav-item">
            <button type="button"
                    class="sk-nav-link sk-nav-toggle {{ $masterActive ? 'is-active' : '' }}"
                    data-bs-toggle="collapse"
                    data-bs-target="#{{ $prefix }}MenuMaster"
                    aria-expanded="{{ $masterActive ? 'true' : 'false' }}"
                    aria-controls="{{ $prefix }}MenuMaster"
                    title="Master Data">
                <i class="bi bi-grid-1x2 sk-nav-icon"></i><span>Master Data</span>
                <i class="bi bi-chevron-down sk-caret"></i>
            </button>
            <div class="collapse {{ $masterActive ? 'show' : '' }}" id="{{ $prefix }}MenuMaster">
                <ul class="sk-subnav">
                    <li>
                        <a href="{{ route('kategori.index') }}"
                           class="sk-subnav-link {{ $routeIs('kategori.*') ? 'active' : '' }}">Kategori</a>
                    </li>
                    <li>
                        <a href="{{ route('barang.index') }}"
                           class="sk-subnav-link {{ $routeIs('barang.*') ? 'active' : '' }}">Barang</a>
                    </li>
                    <li>
                        <a href="{{ route('supplier.index') }}"
                           class="sk-subnav-link {{ $routeIs('supplier.*') ? 'active' : '' }}">Supplier</a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="sk-nav-item">
            <button type="button"
                    class="sk-nav-link sk-nav-toggle {{ $inventarisActive ? 'is-active' : '' }}"
                    data-bs-toggle="collapse"
                    data-bs-target="#{{ $prefix }}MenuInventaris"
                    aria-expanded="{{ $inventarisActive ? 'true' : 'false' }}"
                    aria-controls="{{ $prefix }}MenuInventaris"
                    title="Inventaris">
                <i class="bi bi-archive sk-nav-icon"></i><span>Inventaris</span>
                <i class="bi bi-chevron-down sk-caret"></i>
            </button>
            <div class="collapse {{ $inventarisActive ? 'show' : '' }}" id="{{ $prefix }}MenuInventaris">
                <ul class="sk-subnav">
                    <li>
                        <a href="{{ route('barang-masuk.index') }}"
                           class="sk-subnav-link {{ $routeIs('barang-masuk.*') ? 'active' : '' }}">Barang Masuk</a>
                    </li>
                    <li>
                        <a href="{{ route('penyesuaian-stok.index') }}"
                           class="sk-subnav-link {{ $routeIs('penyesuaian-stok.*') ? 'active' : '' }}">Penyesuaian Stok</a>
                    </li>
                    <li>
                        <a href="{{ route('mutasi-stok.index') }}"
                           class="sk-subnav-link {{ $routeIs('mutasi-stok.*') ? 'active' : '' }}">Mutasi Stok</a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="sk-nav-item">
            <button type="button"
                    class="sk-nav-link sk-nav-toggle {{ $transaksiActive ? 'is-active' : '' }}"
                    data-bs-toggle="collapse"
                    data-bs-target="#{{ $prefix }}MenuTransaksi"
                    aria-expanded="{{ $transaksiActive ? 'true' : 'false' }}"
                    aria-controls="{{ $prefix }}MenuTransaksi"
                    title="Transaksi">
                <i class="bi bi-receipt sk-nav-icon"></i><span>Transaksi</span>
                <i class="bi bi-chevron-down sk-caret"></i>
            </button>
            <div class="collapse {{ $transaksiActive ? 'show' : '' }}" id="{{ $prefix }}MenuTransaksi">
                <ul class="sk-subnav">
                    <li>
                        <a href="{{ route('kasir.index') }}"
                           class="sk-subnav-link {{ $routeIs('kasir.*') ? 'active' : '' }}">Kasir</a>
                    </li>
                    <li>
                        <a href="{{ route('transaksi.index') }}"
                           class="sk-subnav-link {{ $routeIs('transaksi.*') ? 'active' : '' }}">Riwayat Transaksi</a>
                    </li>
                    <li>
                        <a href="{{ route('log-checkout-gagal.index') }}"
                           class="sk-subnav-link {{ $routeIs('log-checkout-gagal.*') ? 'active' : '' }}">Log Checkout Gagal</a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="sk-nav-item">
            <a href="{{ route('laporan.index') }}"
               class="sk-nav-link {{ $routeIs('laporan.*') ? 'active' : '' }}"
               title="Laporan">
                <i class="bi bi-file-earmark-bar-graph sk-nav-icon"></i><span>Laporan</span>
            </a>
        </li>

        <li class="sk-nav-item">
            <a href="{{ route('simulasi-online.index') }}"
               class="sk-nav-link {{ $routeIs('simulasi-online.*') ? 'active' : '' }}"
               title="Simulasi Online">
                <i class="bi bi-globe sk-nav-icon"></i><span>Simulasi Online</span>
            </a>
        </li>

        <li class="sk-nav-item">
            <a href="{{ route('pengguna.index') }}"
               class="sk-nav-link {{ $routeIs('pengguna.*') ? 'active' : '' }}"
               title="Pengguna">
                <i class="bi bi-people sk-nav-icon"></i><span>Pengguna</span>
            </a>
        </li>

        <li class="sk-nav-item">
            <button type="button"
                    class="sk-nav-link sk-nav-toggle {{ $pengaturanActive ? 'is-active' : '' }}"
                    data-bs-toggle="collapse"
                    data-bs-target="#{{ $prefix }}MenuPengaturan"
                    aria-expanded="{{ $pengaturanActive ? 'true' : 'false' }}"
                    aria-controls="{{ $prefix }}MenuPengaturan"
                    title="Pengaturan">
                <i class="bi bi-gear sk-nav-icon"></i><span>Pengaturan</span>
                <i class="bi bi-chevron-down sk-caret"></i>
            </button>
            <div class="collapse {{ $pengaturanActive ? 'show' : '' }}" id="{{ $prefix }}MenuPengaturan">
                <ul class="sk-subnav">
                    <li>
                        <a href="{{ route('pengaturan.pembayaran.index') }}"
                           class="sk-subnav-link {{ $routeIs('pengaturan.pembayaran.*') ? 'active' : '' }}">Metode Pembayaran</a>
                    </li>
                </ul>
            </div>
        </li>
    @else
        <li class="sk-nav-item">
            <button type="button"
                    class="sk-nav-link sk-nav-toggle {{ $transaksiActive ? 'is-active' : '' }}"
                    data-bs-toggle="collapse"
                    data-bs-target="#{{ $prefix }}MenuTransaksi"
                    aria-expanded="{{ $transaksiActive ? 'true' : 'false' }}"
                    aria-controls="{{ $prefix }}MenuTransaksi"
                    title="Transaksi">
                <i class="bi bi-receipt sk-nav-icon"></i><span>Transaksi</span>
                <i class="bi bi-chevron-down sk-caret"></i>
            </button>
            <div class="collapse {{ $transaksiActive ? 'show' : '' }}" id="{{ $prefix }}MenuTransaksi">
                <ul class="sk-subnav">
                    <li>
                        <a href="{{ route('kasir.index') }}"
                           class="sk-subnav-link {{ $routeIs('kasir.*') ? 'active' : '' }}">Kasir</a>
                    </li>
                    <li>
                        <a href="{{ route('transaksi.index') }}"
                           class="sk-subnav-link {{ $routeIs('transaksi.*') ? 'active' : '' }}">Riwayat Transaksi</a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="sk-nav-item">
            <a href="{{ route('barang.index') }}"
               class="sk-nav-link {{ $routeIs('barang.*') ? 'active' : '' }}"
               title="Daftar Barang">
                <i class="bi bi-box-seam sk-nav-icon"></i><span>Daftar Barang</span>
            </a>
        </li>
    @endif

    <li class="sk-nav-label">Akun</li>

    <li class="sk-nav-item">
        <a href="{{ route('profil.index') }}"
           class="sk-nav-link {{ $routeIs('profil.*') ? 'active' : '' }}"
           title="Profil">
            <i class="bi bi-person-circle sk-nav-icon"></i><span>Profil</span>
        </a>
    </li>

    <li class="sk-nav-item">
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="sk-nav-link sk-nav-danger" title="Logout">
                <i class="bi bi-box-arrow-right sk-nav-icon"></i><span>Logout</span>
            </button>
        </form>
    </li>
</ul>
