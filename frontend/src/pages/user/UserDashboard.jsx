import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Smartphone,
  SlidersHorizontal,
  Scale,
  History,
  Sparkles,
  ArrowRight,
  AlertTriangle,
  CheckCircle2,
  Award,
  X,
} from 'lucide-react';
import { apiFetch, formatNumber, formatRupiah, formatTanggal } from '../../api';
import { useToast } from '../../components/Toast';

export default function UserDashboard({ user }) {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [activeInfo, setActiveInfo] = useState(null);
  const { showToast } = useToast();

  useEffect(() => {
    let mounted = true;
    async function load() {
      try {
        const res = await apiFetch('dashboard.php');
        if (mounted && res.success) {
          setData(res.data);
        } else if (mounted) {
          showToast(res.message || 'Gagal memuat dashboard.', 'error');
        }
      } catch (err) {
        if (mounted) showToast(err.message, 'error');
      } finally {
        if (mounted) setLoading(false);
      }
    }
    load();
    return () => {
      mounted = false;
    };
  }, [showToast]);

  if (loading) {
    return (
      <div className="empty-state">
        <div className="spinner" />
        <p>Memuat ringkasan dashboard...</p>
      </div>
    );
  }

  const kpi = data?.kpi || {};
  const bobot = data?.bobot_ahp || [];
  const last = data?.perhitungan_terakhir || null;

  const ahpBadge =
    kpi.ahp_status === 'konsisten'
      ? { cls: 'badge-green', label: 'Konsisten' }
      : kpi.ahp_status === 'kedaluwarsa'
      ? { cls: 'badge-amber', label: 'Kedaluwarsa' }
      : kpi.ahp_status === 'tidak_konsisten'
      ? { cls: 'badge-red', label: 'Tidak Konsisten' }
      : { cls: 'badge-gray', label: 'Belum Diisi' };

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Halo, {user?.nama}</h2>
          <p>Ringkasan pembobotan AHP dan hasil rekomendasi smartphone TOPSIS Anda.</p>
        </div>
      </div>

      {kpi.ahp_status !== 'konsisten' && (
        <div className={`alert ${kpi.ahp_status === 'kedaluwarsa' ? 'alert-warning' : 'alert-info'}`}>
          <AlertTriangle size={18} style={{ flexShrink: 0, marginTop: 2 }} />
          <div>
            <strong>
              {kpi.ahp_status === 'kedaluwarsa'
                ? 'Bobot AHP Anda Kedaluwarsa!'
                : 'Bobot AHP Belum Siap.'}
            </strong>{' '}
            {kpi.ahp_status === 'kedaluwarsa'
              ? 'Matriks AHP direset atau kriteria aktif berubah sehingga bobot lama tidak berlaku. Silakan hitung ulang di menu Pembobotan AHP.'
              : 'Lengkapi perbandingan berpasangan pada menu Pembobotan AHP hingga CR <= 0.10 sebelum menjalankan rekomendasi TOPSIS.'}{' '}
            <Link to="/ahp" style={{ fontWeight: 700 }}>
              Buka Pembobotan AHP →
            </Link>
          </div>
        </div>
      )}

      <div className="kpi-grid">
        <button type="button" className="kpi-card kpi-card-interactive" onClick={() => setActiveInfo({ title: 'Status Bobot AHP', text: 'Status menunjukkan apakah perbandingan kriteria Anda sudah menghasilkan bobot yang konsisten. Nilai CR harus tidak lebih dari 0,10 agar dapat digunakan dalam rekomendasi.' })}>
          <div>
            <div className="kpi-label">Status Bobot AHP</div>
            <div style={{ marginTop: 8 }}>
              <span className={`badge ${ahpBadge.cls}`}>{ahpBadge.label}</span>
            </div>
            <div className="kpi-sub">
              {kpi.ahp_cr !== null && kpi.ahp_cr !== undefined
                ? `CR = ${formatNumber(kpi.ahp_cr, 6)} (syarat <= 0.10)`
                : 'Belum ada hasil perhitungan'}
            </div>
          </div>
          <div className={`kpi-icon ${kpi.ahp_status === 'konsisten' ? 'green' : 'amber'}`}>
            {kpi.ahp_status === 'konsisten' ? <CheckCircle2 size={20} /> : <Scale size={20} />}
          </div>
        </button>

        <button type="button" className="kpi-card kpi-card-interactive" onClick={() => setActiveInfo({ title: 'Smartphone Tersedia', text: 'Jumlah alternatif smartphone aktif yang memiliki data di katalog dan dapat dipertimbangkan dalam perhitungan rekomendasi.' })}>
          <div>
            <div className="kpi-label">Smartphone Tersedia</div>
            <div className="kpi-value">{kpi.total_smartphone_aktif ?? 0}</div>
            <div className="kpi-sub">Alternatif aktif di katalog</div>
          </div>
          <div className="kpi-icon blue">
            <Smartphone size={20} />
          </div>
        </button>

        <button type="button" className="kpi-card kpi-card-interactive" onClick={() => setActiveInfo({ title: 'Kriteria Aktif', text: 'Jumlah kriteria yang digunakan untuk membandingkan smartphone, seperti harga, RAM, baterai, kamera, performa, dan berat.' })}>
          <div>
            <div className="kpi-label">Kriteria Aktif</div>
            <div className="kpi-value">{kpi.total_kriteria_aktif ?? 0}</div>
            <div className="kpi-sub">Benefit & Cost</div>
          </div>
          <div className="kpi-icon blue">
            <SlidersHorizontal size={20} />
          </div>
        </button>

        <button type="button" className="kpi-card kpi-card-interactive" onClick={() => setActiveInfo({ title: 'Total Riwayat Saya', text: 'Jumlah perhitungan rekomendasi TOPSIS yang pernah Anda jalankan dan tersimpan di akun ini.' })}>
          <div>
            <div className="kpi-label">Total Riwayat Saya</div>
            <div className="kpi-value">{kpi.total_riwayat ?? 0}</div>
            <div className="kpi-sub">Perhitungan TOPSIS tersimpan</div>
          </div>
          <div className="kpi-icon green">
            <History size={20} />
          </div>
        </button>
      </div>

      <div className="grid-2">
        <div className="card">
          <div className="card-header">
            <h3>
              <Scale size={17} /> Bobot Prioritas AHP Anda
            </h3>
            <Link to="/ahp" className="btn btn-xs btn-secondary">
              Ubah Bobot
            </Link>
          </div>
          <div className="card-body">
            {bobot.length === 0 ? (
              <div className="empty-state" style={{ padding: '24px 12px' }}>
                <p>Belum ada bobot AHP tersimpan.</p>
                <Link to="/ahp" className="btn btn-sm btn-primary" style={{ marginTop: 12 }}>
                  Mulai Pembobotan AHP
                </Link>
              </div>
            ) : (
              <div className="bar-chart">
                {bobot.map((b) => (
                  <div className="bar-row" key={b.kriteria_id}>
                    <div className="bar-label">
                      <strong>{b.kode}</strong> {b.nama}
                    </div>
                    <div className="bar-track">
                      <div
                        className="bar-fill"
                        style={{ width: `${Math.min(100, b.bobot * 100 * 1.8)}%` }}
                      />
                    </div>
                    <div className="bar-value">{(b.bobot * 100).toFixed(2)}%</div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>

        <div className="card">
          <div className="card-header">
            <h3>
              <Award size={17} /> Top 5 Rekomendasi Terakhir
            </h3>
            {last && (
              <Link to={`/rekomendasi/${last.id}/langkah`} className="btn btn-xs btn-secondary">
                Lihat Langkah <ArrowRight size={13} />
              </Link>
            )}
          </div>
          <div className="card-body" style={{ padding: last ? 0 : 20 }}>
            {!last || !last.top5?.length ? (
              <div className="empty-state" style={{ padding: '24px 12px' }}>
                <p>Anda belum pernah menjalankan perhitungan rekomendasi TOPSIS.</p>
                <Link to="/rekomendasi" className="btn btn-sm btn-primary" style={{ marginTop: 12 }}>
                  Cari Rekomendasi Sekarang
                </Link>
              </div>
            ) : (
              <>
                <div style={{ padding: '12px 20px', fontSize: 12.5, color: '#64748b', borderBottom: '1px solid #e2e8f0' }}>
                  Tanggal: <strong>{formatTanggal(last.tanggal)}</strong> • Kandidat:{' '}
                  <strong>{last.jumlah_alternatif} HP</strong>
                </div>
                <div className="table-wrap">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th className="center">#</th>
                        <th>Smartphone</th>
                        <th className="num">Harga</th>
                        <th className="num">Nilai V</th>
                      </tr>
                    </thead>
                    <tbody>
                      {last.top5.map((item) => (
                        <tr key={item.alternatif_id} className={item.peringkat === 1 ? 'row-highlight' : ''}>
                          <td className="center">
                            <span className={`badge ${item.peringkat === 1 ? 'badge-green' : 'badge-gray'}`}>
                              #{item.peringkat}
                            </span>
                          </td>
                          <td>
                            <strong>
                              {item.kode} ({item.model})
                            </strong>
                            <div style={{ fontSize: 12, color: '#64748b' }}>
                              {item.merek} • {item.chipset}
                            </div>
                          </td>
                          <td className="num">{formatRupiah(item.harga)}</td>
                          <td className="num">
                            <strong>{formatNumber(item.nilai_v, 6)}</strong>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </>
            )}
          </div>
        </div>
      </div>
      {activeInfo && (
        <div className="modal-overlay" onClick={() => setActiveInfo(null)}>
          <div className="modal-box" role="dialog" aria-modal="true" aria-labelledby="user-kpi-title" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header"><h3 id="user-kpi-title">{activeInfo.title}</h3><button type="button" className="btn btn-xs btn-secondary" aria-label="Tutup" onClick={() => setActiveInfo(null)}><X size={15} /></button></div>
            <div className="modal-body"><p>{activeInfo.text}</p></div>
            <div className="modal-footer"><button type="button" className="btn btn-primary" onClick={() => setActiveInfo(null)}>Mengerti</button></div>
          </div>
        </div>
      )}
    </div>
  );
}
