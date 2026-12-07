import React, { useEffect, useState } from 'react';
import { Search, Smartphone, Eye, X, Cpu, Calendar } from 'lucide-react';
import { apiFetch, formatRupiah } from '../../api';
import { useToast } from '../../components/Toast';
import SmartphoneImage from '../../components/SmartphoneImage';

export default function KatalogPage() {
  const [items, setItems] = useState([]);
  const [kriteria, setKriteria] = useState([]);
  const [merekList, setMerekList] = useState([]);
  const [search, setSearch] = useState('');
  const [merek, setMerek] = useState('');
  const [maxHarga, setMaxHarga] = useState('');
  const [sortBy, setSortBy] = useState('kode');
  const [page, setPage] = useState(1);
  const pageSize = 12;
  const [loading, setLoading] = useState(true);
  const [selectedHp, setSelectedHp] = useState(null);
  const { showToast } = useToast();

  useEffect(() => {
    let mounted = true;
    async function load() {
      setLoading(true);
      try {
        const params = new URLSearchParams({ aktif_only: '1' });
        if (search.trim()) params.append('search', search.trim());
        if (merek) params.append('merek', merek);
        if (maxHarga) params.append('max_harga', maxHarga);

        const res = await apiFetch(`smartphone.php?${params.toString()}`);
        if (!mounted) return;
        if (res.success) {
          setItems(res.data.items || []);
          setKriteria(res.data.kriteria || []);
          setMerekList(res.data.merek_list || []);
        } else {
          showToast(res.message || 'Gagal memuat katalog.', 'error');
        }
      } catch (err) {
        if (mounted) showToast(err.message, 'error');
      } finally {
        if (mounted) setLoading(false);
      }
    }
    const timer = setTimeout(load, 200);
    return () => {
      mounted = false;
      clearTimeout(timer);
    };
  }, [search, merek, maxHarga, showToast]);

  useEffect(() => {
    setPage(1);
  }, [search, merek, maxHarga, sortBy]);

  const sortedItems = [...items].sort((a, b) => {
    if (sortBy === 'harga' || sortBy === 'ram') {
      const key = sortBy === 'harga' ? 'C1' : 'C2';
      return Number(a.nilai_by_kode?.[key] || 0) - Number(b.nilai_by_kode?.[key] || 0);
    }
    if (sortBy === 'merek') {
      return `${a.merek} ${a.model}`.localeCompare(`${b.merek} ${b.model}`, 'id');
    }
    return a.kode.localeCompare(b.kode, 'id');
  });
  const pageCount = Math.max(1, Math.ceil(sortedItems.length / pageSize));
  const visibleItems = sortedItems.slice((page - 1) * pageSize, page * pageSize);

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Katalog Smartphone</h2>
          <p>Jelajahi seluruh data smartphone aktif beserta spesifikasi lengkapnya.</p>
        </div>
        <span className="badge badge-blue" style={{ padding: '7px 12px', fontSize: 13 }}>
          Menampilkan {items.length} Smartphone
        </span>
      </div>

      <div className="card">
        <div className="card-body">
          <div className="filter-bar" style={{ marginBottom: 0 }}>
            <div className="search-box">
              <Search size={16} />
              <input
                type="text"
                className="form-control"
                placeholder="Cari kode, merek, model, atau chipset..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
              />
            </div>

            <select
              className="form-control"
              style={{ width: 170 }}
              value={merek}
              onChange={(e) => setMerek(e.target.value)}
            >
              <option value="">Semua Merek</option>
              {merekList.map((m) => (
                <option key={m} value={m}>
                  {m}
                </option>
              ))}
            </select>

            <select
              className="form-control"
              style={{ width: 190 }}
              value={sortBy}
              onChange={(e) => setSortBy(e.target.value)}
              aria-label="Urutkan katalog"
            >
              <option value="kode">Urutkan: Kode</option>
              <option value="merek">Urutkan: Merek</option>
              <option value="harga">Urutkan: Harga terendah</option>
              <option value="ram">Urutkan: RAM terendah</option>
            </select>

            <select
              className="form-control"
              style={{ width: 200 }}
              value={maxHarga}
              onChange={(e) => setMaxHarga(e.target.value)}
            >
              <option value="">Semua Rentang Harga</option>
              <option value="4000000">≤ Rp 4.000.000</option>
              <option value="7000000">≤ Rp 7.000.000</option>
              <option value="10000000">≤ Rp 10.000.000</option>
              <option value="15000000">≤ Rp 15.000.000</option>
            </select>
          </div>
        </div>
      </div>

      {loading ? (
        <div className="empty-state">
          <div className="spinner" />
          <p>Memuat katalog smartphone...</p>
        </div>
      ) : items.length === 0 ? (
        <div className="empty-state">
          <Smartphone size={36} />
          <h4>Smartphone Tidak Ditemukan</h4>
          <p>Coba ubah kata kunci pencarian atau longgarkan filter merek/harga.</p>
        </div>
      ) : (
        <div className="katalog-grid">
          {visibleItems.map((hp) => (
            <div className="hp-card" key={hp.id}>
              <SmartphoneImage brand={hp.merek} model={hp.model} image={hp.gambar} />
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span className="badge badge-blue">{hp.kode}</span>
                <span className="badge badge-gray">{hp.merek}</span>
              </div>

              <div>
                <h4 style={{ fontSize: 15.5, fontWeight: 700, color: '#0f172a' }}>{hp.model}</h4>
                <div style={{ fontSize: 12.5, color: '#64748b', marginTop: 3 }}>
                  {hp.chipset} • {hp.tahun_rilis}
                </div>
              </div>

              <div className="hp-price">{formatRupiah(hp.nilai_by_kode?.C1)}</div>

              <div className="hp-specs">
                <div>
                  RAM: <strong>{hp.nilai_by_kode?.C2 ?? '-'} GB</strong>
                </div>
                <div>
                  Baterai: <strong>{hp.nilai_by_kode?.C3 ?? '-'} mAh</strong>
                </div>
                <div>
                  Kamera: <strong>{hp.nilai_by_kode?.C4 ?? '-'} MP</strong>
                </div>
                <div>
                  Prosesor: <strong>{hp.nilai_by_kode?.C5 ?? '-'}/100</strong>
                </div>
              </div>

              <button
                type="button"
                className="btn btn-sm btn-secondary"
                style={{ marginTop: 'auto', width: '100%' }}
                onClick={() => setSelectedHp(hp)}
              >
                <Eye size={14} /> Lihat Detail Spesifikasi
              </button>
            </div>
          ))}
        </div>
      )}

      {!loading && sortedItems.length > pageSize && (
        <div className="page-actions" style={{ justifyContent: 'center', marginTop: 18 }}>
          <button
            type="button"
            className="btn btn-secondary"
            onClick={() => setPage((current) => Math.max(1, current - 1))}
            disabled={page === 1}
          >
            Sebelumnya
          </button>
          <span className="badge badge-gray" style={{ alignSelf: 'center' }}>
            Halaman {page} dari {pageCount}
          </span>
          <button
            type="button"
            className="btn btn-secondary"
            onClick={() => setPage((current) => Math.min(pageCount, current + 1))}
            disabled={page >= pageCount}
          >
            Berikutnya
          </button>
        </div>
      )}

      {/* Modal Detail Smartphone (U-08) */}
      {selectedHp && (
        <div className="modal-overlay" onClick={() => setSelectedHp(null)}>
          <div className="modal-box" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>
                {selectedHp.kode} — {selectedHp.merek} {selectedHp.model}
              </h3>
              <button
                className="btn btn-xs btn-secondary"
                onClick={() => setSelectedHp(null)}
                aria-label="Tutup"
              >
                <X size={15} />
              </button>
            </div>
            <div className="modal-body">
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10, marginBottom: 16 }}>
                <span className="badge badge-blue">
                  <Cpu size={13} /> {selectedHp.chipset}
                </span>
                <span className="badge badge-gray">
                  <Calendar size={13} /> Rilis {selectedHp.tahun_rilis}
                </span>
              </div>

              <table className="data-table">
                <thead>
                  <tr>
                    <th style={{ textAlign: 'left' }}>Kriteria</th>
                    <th style={{ textAlign: 'left' }}>Jenis</th>
                    <th className="num">Nilai Spesifikasi</th>
                  </tr>
                </thead>
                <tbody>
                  {kriteria.map((k) => {
                    const val = selectedHp.nilai?.[k.id];
                    return (
                      <tr key={k.id}>
                        <td style={{ textAlign: 'left' }}>
                          <strong>{k.kode}</strong> — {k.nama}
                        </td>
                        <td style={{ textAlign: 'left' }}>
                          <span
                            className={`badge ${
                              k.jenis === 'benefit' ? 'badge-green' : 'badge-amber'
                            }`}
                          >
                            {k.jenis}
                          </span>
                        </td>
                        <td className="num">
                          <strong>
                            {val === undefined || val === null
                              ? '-'
                              : k.kode === 'C1'
                              ? formatRupiah(val)
                              : `${Number(val).toLocaleString('id-ID')} ${k.satuan}`}
                          </strong>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
            <div className="modal-footer">
              <button className="btn btn-primary" onClick={() => setSelectedHp(null)}>
                Tutup
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
