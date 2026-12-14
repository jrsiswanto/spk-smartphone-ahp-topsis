import React, { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ArrowLeft, Download, FileSpreadsheet } from 'lucide-react';
import { apiFetch, downloadCsv, formatNumber, formatRupiah, formatTanggal } from '../../api';
import { useToast } from '../../components/Toast';

export default function LangkahPage({ user }) {
  const { id } = useParams();
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [activeTab, setActiveTab] = useState('semua');
  const { showToast } = useToast();

  useEffect(() => {
    let mounted = true;
    async function load() {
      try {
        const res = await apiFetch(`topsis.php?id=${id}`);
        if (!mounted) return;
        if (!res.success) {
          showToast(res.message || 'Gagal memuat detail langkah perhitungan.', 'error');
          return;
        }
        setData(res.data);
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
  }, [id, showToast]);

  async function handleExport() {
    try {
      await downloadCsv(`riwayat.php?action=export_csv&id=${id}`, `rekomendasi_spk_${id}.csv`);
      showToast('File CSV berhasil diunduh.', 'success');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  if (loading) {
    return (
      <div className="empty-state">
        <div className="spinner" />
        <p>Menyusun seluruh matriks tahapan perhitungan TOPSIS...</p>
      </div>
    );
  }

  if (!data || !data.langkah) {
    return (
      <div className="empty-state">
        <h4>Data Perhitungan Tidak Ditemukan</h4>
        <Link to={user?.role === 'admin' ? '/admin/riwayat' : '/riwayat'} className="btn btn-primary">
          <ArrowLeft size={15} /> Kembali ke Riwayat
        </Link>
      </div>
    );
  }

  const { perhitungan, langkah } = data;
  const kriteria = langkah.kriteria || [];
  const rows = langkah.tahapan_per_alternatif || [];
  const ranking = langkah.ranking || [];
  const backUrl = user?.role === 'admin' ? '/admin/riwayat' : '/riwayat';

  const showSection = (key) => activeTab === 'semua' || activeTab === key;

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Detail Langkah Perhitungan TOPSIS (#{perhitungan.id})</h2>
          <p>
            Pengguna: <strong>{perhitungan.nama_user}</strong> • Tanggal:{' '}
            <strong>{formatTanggal(perhitungan.tanggal)}</strong> • Kandidat:{' '}
            <strong>{perhitungan.jumlah_alternatif} smartphone</strong>
            {perhitungan.profil_bobot && (
              <>
                {' '}
                | Profil bobot: <strong>{perhitungan.profil_bobot}</strong>
              </>
            )}
            {perhitungan.cr !== null && (
              <>
                {' '}
                • CR AHP: <strong>{formatNumber(perhitungan.cr, 6)}</strong>
              </>
            )}
          </p>
        </div>
        <div className="page-actions">
          <Link to={backUrl} className="btn btn-secondary">
            <ArrowLeft size={15} /> Kembali
          </Link>
          <button type="button" className="btn btn-success" onClick={handleExport}>
            <Download size={15} /> Export CSV
          </button>
        </div>
      </div>

      {/* Ringkasan Filter & Bobot */}
      <div className="card">
        <div className="card-header">
          <h3>
            <FileSpreadsheet size={16} /> Parameter Filter &amp; Bobot yang Digunakan
          </h3>
        </div>
        <div className="card-body">
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10, marginBottom: 12 }}>
            <span className="badge badge-gray">
              Anggaran Maks:{' '}
              <strong>
                {perhitungan.filter?.max_harga
                  ? formatRupiah(perhitungan.filter.max_harga)
                  : 'Tanpa Batas'}
              </strong>
            </span>
            <span className="badge badge-gray">
              RAM Min:{' '}
              <strong>
                {perhitungan.filter?.min_ram ? `${perhitungan.filter.min_ram} GB` : 'Semua'}
              </strong>
            </span>
            <span className="badge badge-gray">
              Baterai Min:{' '}
              <strong>
                {perhitungan.filter?.min_baterai
                  ? `${perhitungan.filter.min_baterai} mAh`
                  : 'Semua'}
              </strong>
            </span>
            <span className="badge badge-gray">
              Merek: <strong>{perhitungan.filter?.merek || 'Semua Merek'}</strong>
            </span>
          </div>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
            {kriteria.map((k, idx) => (
              <span key={k.id} className="badge badge-blue">
                {k.kode} {k.nama} ({k.jenis}): W = <strong>{formatNumber(langkah.bobot[idx], 6)}</strong>
              </span>
            ))}
          </div>
        </div>
      </div>

      {/* Tab Navigasi Tahap */}
      <div className="tabs">
        {[
          { key: 'semua', label: 'Tampilkan Semua (X → V)' },
          { key: 'x', label: '1. Matriks X' },
          { key: 'r', label: '2. Normalisasi R' },
          { key: 'y', label: '3. Terbobot Y' },
          { key: 'ideal', label: '4. Solusi Ideal A+/A-' },
          { key: 'v', label: '5. Jarak D+/D- & Ranking V' },
        ].map((t) => (
          <button
            key={t.key}
            type="button"
            className={`tab-btn ${activeTab === t.key ? 'active' : ''}`}
            onClick={() => setActiveTab(t.key)}
          >
            {t.label}
          </button>
        ))}
      </div>

      {/* LANGKAH 1: MATRIKS KEPUTUSAN (X) + PEMBAGI */}
      {showSection('x') && (
        <div className="card">
          <div className="card-header">
            <h3>Langkah 1: Matriks Keputusan (X) &amp; Pembagi Euclidean</h3>
          </div>
          <div className="card-body" style={{ padding: 0 }}>
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th>Smartphone</th>
                    {kriteria.map((k) => (
                      <th key={k.id} className="num">
                        {k.kode} ({k.satuan})
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r) => (
                    <tr key={r.alternatif_id}>
                      <td>
                        <strong>{r.kode}</strong>
                      </td>
                      <td>
                        {r.merek} {r.model}
                      </td>
                      {r.x.map((val, j) => (
                        <td key={j} className="num">
                          {kriteria[j]?.kode === 'C1'
                            ? formatRupiah(val)
                            : Number(val).toLocaleString('id-ID')}
                        </td>
                      ))}
                    </tr>
                  ))}
                  <tr style={{ background: '#eff6ff', fontWeight: 700 }}>
                    <td colSpan={2}>Pembagi √(Σ x_ij²)</td>
                    {langkah.pembagi.map((p, j) => (
                      <td key={j} className="num">
                        {formatNumber(p, 4)}
                      </td>
                    ))}
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* LANGKAH 2: MATRIKS TERNORMALISASI (R) */}
      {showSection('r') && (
        <div className="card">
          <div className="card-header">
            <h3>Langkah 2: Matriks Ternormalisasi (R = x_ij / √Σx_ij²)</h3>
          </div>
          <div className="card-body" style={{ padding: 0 }}>
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th>Smartphone</th>
                    {kriteria.map((k) => (
                      <th key={k.id} className="num">
                        {k.kode}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r) => (
                    <tr key={r.alternatif_id}>
                      <td>
                        <strong>{r.kode}</strong>
                      </td>
                      <td>{r.model}</td>
                      {r.r.map((val, j) => (
                        <td key={j} className="num">
                          {formatNumber(val, 6)}
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* LANGKAH 3: MATRIKS TERNORMALISASI TERBOBOT (Y) */}
      {showSection('y') && (
        <div className="card">
          <div className="card-header">
            <h3>Langkah 3: Matriks Ternormalisasi Terbobot (Y = W_j × R_ij)</h3>
          </div>
          <div className="card-body" style={{ padding: 0 }}>
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th>Smartphone</th>
                    {kriteria.map((k, j) => (
                      <th key={k.id} className="num">
                        {k.kode} (W={formatNumber(langkah.bobot[j], 4)})
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {rows.map((r) => (
                    <tr key={r.alternatif_id}>
                      <td>
                        <strong>{r.kode}</strong>
                      </td>
                      <td>{r.model}</td>
                      {r.y.map((val, j) => (
                        <td key={j} className="num">
                          {formatNumber(val, 6)}
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* LANGKAH 4: SOLUSI IDEAL POSITIF (A+) & NEGATIF (A-) */}
      {showSection('ideal') && (
        <div className="card">
          <div className="card-header">
            <h3>Langkah 4: Solusi Ideal Positif (A⁺) dan Solusi Ideal Negatif (A⁻)</h3>
          </div>
          <div className="card-body" style={{ padding: 0 }}>
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th>Solusi Ideal</th>
                    {kriteria.map((k) => (
                      <th key={k.id} className="num">
                        {k.kode} ({k.jenis})
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  <tr style={{ background: '#ecfdf5' }}>
                    <td>
                      <strong style={{ color: '#065f46' }}>A⁺ (Ideal Positif)</strong>
                      <div style={{ fontSize: 11.5, color: '#047857' }}>
                        Benefit: max(Y) | Cost: min(Y)
                      </div>
                    </td>
                    {langkah.ideal_positif.map((val, j) => (
                      <td key={j} className="num">
                        <strong>{formatNumber(val, 6)}</strong>
                      </td>
                    ))}
                  </tr>
                  <tr style={{ background: '#fef2f2' }}>
                    <td>
                      <strong style={{ color: '#991b1b' }}>A⁻ (Ideal Negatif)</strong>
                      <div style={{ fontSize: 11.5, color: '#b91c1c' }}>
                        Benefit: min(Y) | Cost: max(Y)
                      </div>
                    </td>
                    {langkah.ideal_negatif.map((val, j) => (
                      <td key={j} className="num">
                        <strong>{formatNumber(val, 6)}</strong>
                      </td>
                    ))}
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {/* LANGKAH 5 & 6: JARAK IDEAL (D+, D-) & NILAI PREFERENSI (V) */}
      {showSection('v') && (
        <div className="card">
          <div className="card-header">
            <h3>Langkah 5 &amp; 6: Jarak Solusi Ideal (D⁺, D⁻), Nilai Preferensi (V), dan Peringkat</h3>
          </div>
          <div className="card-body" style={{ padding: 0 }}>
            <div className="table-wrap">
              <table className="data-table">
                <thead>
                  <tr>
                    <th className="center">Peringkat</th>
                    <th>Kode</th>
                    <th>Merek &amp; Model</th>
                    <th>Chipset</th>
                    <th className="num">D⁺ (Jarak Ideal Positif)</th>
                    <th className="num">D⁻ (Jarak Ideal Negatif)</th>
                    <th className="num">Nilai V = D⁻ / (D⁻ + D⁺)</th>
                  </tr>
                </thead>
                <tbody>
                  {ranking.map((r) => (
                    <tr key={r.alternatif_id} className={r.peringkat === 1 ? 'row-highlight' : ''}>
                      <td className="center">
                        <span className={`badge ${r.peringkat === 1 ? 'badge-green' : 'badge-gray'}`}>
                          #{r.peringkat}
                        </span>
                      </td>
                      <td>
                        <strong>{r.kode}</strong>
                      </td>
                      <td>
                        <strong>{r.model}</strong> ({r.merek})
                      </td>
                      <td>{r.chipset}</td>
                      <td className="num">{formatNumber(r.d_plus, 6)}</td>
                      <td className="num">{formatNumber(r.d_minus, 6)}</td>
                      <td className="num">
                        <strong style={{ color: r.peringkat === 1 ? '#059669' : '#0f172a' }}>
                          {formatNumber(r.nilai_v, 6)}
                        </strong>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
