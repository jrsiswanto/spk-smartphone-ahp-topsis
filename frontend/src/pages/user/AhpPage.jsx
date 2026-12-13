import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Scale,
  Calculator,
  RotateCcw,
  Sparkles,
  CheckCircle2,
  XCircle,
  AlertTriangle,
  Wand2,
} from 'lucide-react';
import { apiFetch, formatNumber } from '../../api';
import { useToast } from '../../components/Toast';

const SAATY_OPTIONS = [
  { value: 1 / 9, label: '1/9 (Mutlak kurang penting)' },
  { value: 1 / 8, label: '1/8' },
  { value: 1 / 7, label: '1/7 (Sangat kurang penting)' },
  { value: 1 / 6, label: '1/6' },
  { value: 1 / 5, label: '1/5 (Lebih kurang penting)' },
  { value: 1 / 4, label: '1/4' },
  { value: 1 / 3, label: '1/3 (Sedikit kurang penting)' },
  { value: 1 / 2, label: '1/2' },
  { value: 1, label: '1 (Sama penting)' },
  { value: 2, label: '2' },
  { value: 3, label: '3 (Sedikit lebih penting)' },
  { value: 4, label: '4' },
  { value: 5, label: '5 (Lebih penting)' },
  { value: 6, label: '6' },
  { value: 7, label: '7 (Sangat lebih penting)' },
  { value: 8, label: '8' },
  { value: 9, label: '9 (Mutlak lebih penting)' },
];

function snapToSaaty(val) {
  let best = SAATY_OPTIONS[8].value;
  let minDiff = Infinity;
  for (const opt of SAATY_OPTIONS) {
    const diff = Math.abs(opt.value - val);
    if (diff < minDiff) {
      minDiff = diff;
      best = opt.value;
    }
  }
  return best;
}

export default function AhpPage() {
  const [kriteria, setKriteria] = useState([]);
  const [matriks, setMatriks] = useState([]);
  const [presetDefault, setPresetDefault] = useState([]);
  const [statusTersimpan, setStatusTersimpan] = useState('belum_diisi');
  const [hasil, setHasil] = useState(null);
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const { showToast } = useToast();

  useEffect(() => {
    let mounted = true;
    async function load() {
      try {
        const res = await apiFetch('ahp.php');
        if (!mounted) return;
        if (!res.success) {
          showToast(res.message || 'Gagal memuat data AHP.', 'error');
          return;
        }
        const d = res.data;
        setKriteria(d.kriteria || []);
        const loadedMatrix = d.matriks || [];
        setMatriks(loadedMatrix.map((row, i) => row.map((value, j) => (i === j ? 1 : value))));
        setPresetDefault(d.preset_default || []);
        setStatusTersimpan(d.status || 'belum_diisi');
        if (d.detail_perhitungan && d.sudah_tersimpan) {
          setHasil({
            saved: d.status === 'konsisten',
            kriteria: d.kriteria,
            bobot_kriteria: d.bobot_kriteria,
            lambda_max: d.lambda_max,
            ci: d.ci,
            ri: d.ri,
            cr: d.cr,
            konsisten: d.status === 'konsisten',
            status: d.status,
            detail_perhitungan: d.detail_perhitungan,
          });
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

  // Ubah nilai sel (i, j) pada segitiga atas & otomatis isi kebalikannya pada (j, i)
  function handleCellChange(i, j, newVal) {
    if (newVal === '') {
      setMatriks((prev) => {
        const next = prev.map((row) => [...row]);
        next[i][j] = null;
        next[j][i] = null;
        return next;
      });
      return;
    }
    const num = parseFloat(newVal);
    if (!num || num <= 0) return;
    setMatriks((prev) => {
      const next = prev.map((row) => [...row]);
      next[i][j] = num;
      next[j][i] = 1 / num;
      return next;
    });
  }

  async function handleResetMatrix() {
    setSubmitting(true);
    try {
      const res = await apiFetch('ahp.php', {
        method: 'POST',
        body: JSON.stringify({ action: 'reset' }),
      });
      if (!res.success) {
        showToast(res.message || 'Matriks AHP gagal dikosongkan.', 'error');
        return;
      }
      setMatriks(Array.from({ length: kriteria.length }, (_, i) =>
        Array.from({ length: kriteria.length }, (_, j) => (i === j ? 1 : null))
      ));
      setHasil(null);
      setStatusTersimpan(res.data?.status || 'belum_diisi');
      showToast(res.message || 'Matriks dan bobot AHP aktif berhasil direset.', 'success');
    } catch (err) {
      showToast(err.message || 'Gagal mereset matriks AHP.', 'error');
    } finally {
      setSubmitting(false);
    }
  }

  function handleLoadPreset() {
    if (presetDefault.length === kriteria.length) {
      setMatriks(presetDefault.map((r) => [...r]));
      showToast('Matriks preset default yang konsisten berhasil dimuat.', 'info');
    }
  }

  async function saveMatrix(matrix, successMessage = '') {
    setSubmitting(true);
    try {
      const res = await apiFetch('ahp.php', {
        method: 'POST',
        body: JSON.stringify({ matriks: matrix }),
      });

      if (res.data) {
        setHasil(res.data);
      }

      if (res.success) {
        setStatusTersimpan('konsisten');
        showToast(successMessage || res.message, 'success');
        return true;
      } else {
        showToast(res.message || 'Matriks tidak konsisten.', 'error', 6000);
        return false;
      }
    } catch (err) {
      showToast(err.message, 'error');
      return false;
    } finally {
      setSubmitting(false);
    }
  }

  async function handleSubmit(e) {
    e.preventDefault();
    const incomplete = matriks.some((row, i) =>
      row.some((value, j) => i < j && (value === null || value === '' || !Number.isFinite(Number(value))))
    );
    if (incomplete) {
      showToast('Lengkapi semua perbandingan pada segitiga atas sebelum menghitung bobot AHP.', 'error', 6000);
      return;
    }
    await saveMatrix(matriks);
  }

  if (loading) {
    return (
      <div className="empty-state">
        <div className="spinner" />
        <p>Memuat form perbandingan berpasangan AHP...</p>
      </div>
    );
  }

  const n = kriteria.length;

  return (
    <div>
      <div className="page-header">
        <div>
          <h2>Pembobotan Kriteria (Metode AHP)</h2>
          <p>
            Bandingkan tingkat kepentingan antarkriteria menggunakan Skala Saaty (1–9). Segitiga
            bawah otomatis terisi nilai kebalikannya (1/x).
          </p>
        </div>
        <div className="page-actions">
          <button type="button" className="btn btn-secondary" onClick={handleLoadPreset}>
            <Wand2 size={15} /> Muat Preset Default
          </button>
          <button type="button" className="btn btn-secondary" onClick={handleResetMatrix} disabled={submitting}>
            <RotateCcw size={15} /> Reset (Kosongkan)
          </button>
          {statusTersimpan === 'konsisten' && (
            <Link to="/rekomendasi" state={{ autoRun: true }} className="btn btn-success">
              <Sparkles size={15} /> Lanjut ke TOPSIS
            </Link>
          )}
        </div>
      </div>

      {statusTersimpan === 'kedaluwarsa' && (
        <div className="alert alert-warning">
          <AlertTriangle size={18} style={{ flexShrink: 0, marginTop: 2 }} />
          <div>
            <strong>Perhatian (Bobot Kedaluwarsa):</strong> matriks direset atau kriteria aktif berubah. Silakan
            isi dan simpan ulang bobot AHP untuk {n} kriteria aktif saat ini.
          </div>
        </div>
      )}

      {/* Panduan Skala Saaty */}
      <div className="card">
        <div className="card-header">
          <h3>
            <Scale size={17} /> Panduan Skala Perbandingan Saaty (1 – 9)
          </h3>
        </div>
        <div className="card-body" style={{ padding: '14px 20px' }}>
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10, fontSize: 12.5 }}>
            <span className="badge badge-gray">1 = Sama penting</span>
            <span className="badge badge-blue">3 = Sedikit lebih penting</span>
            <span className="badge badge-blue">5 = Lebih penting</span>
            <span className="badge badge-blue">7 = Sangat lebih penting</span>
            <span className="badge badge-blue">9 = Mutlak lebih penting</span>
            <span className="badge badge-gray">2, 4, 6, 8 = Nilai tengah</span>
            <span className="badge badge-amber">1/3 s.d. 1/9 = Kriteria kolom lebih penting</span>
          </div>
        </div>
      </div>

      <div className="alert alert-info ahp-fill-guide">
        <div>
          <strong>Panduan mengisi matriks</strong>
          <ol>
            <li>Pilih satu kriteria pada kolom <strong>Kriteria</strong> sebagai pembanding (baris).</li>
            <li>Baca nama kriteria di bagian atas kolom, lalu tentukan mana yang lebih penting untuk memilih smartphone.</li>
            <li>Pilih skala 1–9 jika kriteria baris lebih penting; pilih 1/2–1/9 jika kriteria kolom lebih penting. Contoh: RAM dibanding harga, bila RAM sedikit lebih penting pilih 3.</li>
            <li>Nilai kebalikan pada segitiga bawah dan nilai 1 pada diagonal terisi otomatis. Setelah semua pasangan dinilai, hitung dan pastikan CR ≤ 0,10.</li>
          </ol>
        </div>
      </div>

      {/* Form Matriks Perbandingan Berpasangan */}
      <form onSubmit={handleSubmit}>
        <div className="card">
          <div className="card-header">
            <h3>
              Matriks Perbandingan Berpasangan ({n} × {n})
            </h3>
            <span style={{ fontSize: 12.5, color: '#64748b' }}>
              Baca: Seberapa penting kriteria <strong>BARIS</strong> dibanding kriteria{' '}
              <strong>KOLOM</strong>?
            </span>
          </div>
          <div className="card-body" style={{ padding: 0 }}>
            <div className="table-wrap">
              <table className="data-table ahp-matrix">
                <thead>
                  <tr>
                    <th style={{ textAlign: 'left', minWidth: 165 }}>Kriteria</th>
                    {kriteria.map((k) => (
                      <th key={k.id}>
                        {k.kode}
                        <div style={{ fontSize: 11, fontWeight: 500, textTransform: 'none' }}>
                          {k.nama}
                        </div>
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {kriteria.map((ki, i) => (
                    <tr key={ki.id}>
                      <td className="ahp-criteria-cell" style={{ textAlign: 'left', fontWeight: 600 }}>
                        {ki.kode} ({ki.nama}){' '}
                        <span
                          className={`badge ${ki.jenis === 'benefit' ? 'badge-green' : 'badge-amber'}`}
                          style={{ marginLeft: 4, fontSize: 10.5 }}
                        >
                          {ki.jenis}
                        </span>
                      </td>
                      {kriteria.map((kj, j) => {
                        const cellVal = matriks[i]?.[j] ?? null;
                        if (i === j) {
                          return (
                            <td key={kj.id} className="ahp-cell-diag">
                              1
                            </td>
                          );
                        }
                        if (i < j) {
                          return (
                            <td key={kj.id}>
                              <select
                                className="ahp-select"
                                value={cellVal === null ? '' : snapToSaaty(cellVal)}
                                onChange={(e) => handleCellChange(i, j, e.target.value)}
                                aria-label={`Perbandingan ${ki.kode} terhadap ${kj.kode}`}
                              >
                                <option value="">Pilih skala</option>
                                {SAATY_OPTIONS.map((opt) => (
                                  <option key={opt.label} value={opt.value}>
                                    {opt.label}
                                  </option>
                                ))}
                              </select>
                            </td>
                          );
                        }
                        return (
                          <td key={kj.id} className="ahp-cell-lower">
                            {cellVal === null ? '' : formatNumber(cellVal, 4)}
                          </td>
                        );
                      })}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
          <div
            style={{
              padding: '16px 20px',
              borderTop: '1px solid #e2e8f0',
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              flexWrap: 'wrap',
              gap: 12,
            }}
          >
            <span style={{ fontSize: 12.5, color: '#64748b' }}>
              Syarat sah: <strong>Consistency Ratio (CR) ≤ 0.10</strong>. Jika CR &gt; 0.10, bobot
              tidak akan disimpan dan TOPSIS diblokir.
            </span>
            <button type="submit" className="btn btn-primary" disabled={submitting}>
              <Calculator size={16} />
              {submitting ? 'Menghitung AHP...' : 'Hitung Bobot & Uji Konsistensi'}
            </button>
          </div>
        </div>
      </form>

      {/* Hasil Perhitungan & Uji Konsistensi AHP */}
      {hasil && (
        <>
          <div className={`alert ${hasil.konsisten ? 'alert-success' : 'alert-danger'}`}>
            {hasil.konsisten ? (
              <CheckCircle2 size={20} style={{ flexShrink: 0, marginTop: 2 }} />
            ) : (
              <XCircle size={20} style={{ flexShrink: 0, marginTop: 2 }} />
            )}
            <div style={{ flex: 1 }}>
              <strong>
                {hasil.konsisten
                  ? 'KONSISTEN (CR ≤ 0.10) (Bobot Prioritas Tersimpan!)'
                  : 'TIDAK KONSISTEN (CR > 0.10) (Bobot Ditolak & TOPSIS Diblokir!)'}
              </strong>
              <div style={{ marginTop: 4 }}>
                Nilai λ_max = <strong>{formatNumber(hasil.lambda_max, 6)}</strong> | CI ={' '}
                <strong>{formatNumber(hasil.ci, 6)}</strong> | RI (n={n}) ={' '}
                <strong>{formatNumber(hasil.ri, 2)}</strong> | CR ={' '}
                <strong>{formatNumber(hasil.cr, 6)}</strong>
              </div>
            </div>
            {hasil.konsisten && (
              <Link to="/rekomendasi" state={{ autoRun: true }} className="btn btn-sm btn-success">
                <Sparkles size={14} /> Cari Rekomendasi
              </Link>
            )}
          </div>

          <div className="grid-2">
            {/* Vektor Bobot */}
            <div className="card">
              <div className="card-header">
                <h3>Vektor Bobot Prioritas (W)</h3>
              </div>
              <div className="card-body" style={{ padding: 0 }}>
                <div className="table-wrap">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>Kriteria</th>
                        <th>Jenis</th>
                        <th className="num">Bobot (W)</th>
                        <th className="num">Persentase</th>
                      </tr>
                    </thead>
                    <tbody>
                      {(hasil.bobot_kriteria || []).map((bk) => (
                        <tr key={bk.kriteria_id}>
                          <td>
                            <strong>{bk.kode}</strong> ({bk.nama})
                          </td>
                          <td>
                            <span
                              className={`badge ${
                                bk.jenis === 'benefit' ? 'badge-green' : 'badge-amber'
                              }`}
                            >
                              {bk.jenis}
                            </span>
                          </td>
                          <td className="num">
                            <strong>{formatNumber(bk.bobot, 6)}</strong>
                          </td>
                          <td className="num">{((bk.bobot || 0) * 100).toFixed(2)}%</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            {/* Ringkasan Uji Konsistensi */}
            <div className="card">
              <div className="card-header">
                <h3>Ringkasan Uji Konsistensi AHP</h3>
              </div>
              <div className="card-body">
                <table className="data-table">
                  <tbody>
                    <tr>
                      <td>Jumlah Kriteria (n)</td>
                      <td className="num">
                        <strong>{n}</strong>
                      </td>
                    </tr>
                    <tr>
                      <td>Nilai Eigen Maksimum (λ_max)</td>
                      <td className="num">
                        <strong>{formatNumber(hasil.lambda_max, 6)}</strong>
                      </td>
                    </tr>
                    <tr>
                      <td>Consistency Index (CI = (λ_max - n) / (n - 1))</td>
                      <td className="num">
                        <strong>{formatNumber(hasil.ci, 6)}</strong>
                      </td>
                    </tr>
                    <tr>
                      <td>Random Index (RI untuk n = {n})</td>
                      <td className="num">
                        <strong>{formatNumber(hasil.ri, 2)}</strong>
                      </td>
                    </tr>
                    <tr>
                      <td>Consistency Ratio (CR = CI / RI)</td>
                      <td className="num">
                        <strong style={{ color: hasil.konsisten ? '#059669' : '#dc2626' }}>
                          {formatNumber(hasil.cr, 6)}
                        </strong>
                      </td>
                    </tr>
                    <tr>
                      <td>Keputusan Uji Konsistensi</td>
                      <td className="num">
                        <span className={`badge ${hasil.konsisten ? 'badge-green' : 'badge-red'}`}>
                          {hasil.konsisten ? 'KONSISTEN (Sah)' : 'TIDAK KONSISTEN'}
                        </span>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          {/* Tabel Matriks Normalisasi AHP */}
          {hasil.detail_perhitungan?.matriks_normalisasi && (
            <div className="card">
              <div className="card-header">
                <h3>Detail Matriks Normalisasi AHP &amp; Rasio Eigen</h3>
              </div>
              <div className="card-body" style={{ padding: 0 }}>
                <div className="table-wrap">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>Kriteria</th>
                        {kriteria.map((k) => (
                          <th key={k.id} className="num">
                            {k.kode}
                          </th>
                        ))}
                        <th className="num">Bobot (W)</th>
                        <th className="num">(M×W)/W</th>
                      </tr>
                    </thead>
                    <tbody>
                      {kriteria.map((k, i) => (
                        <tr key={k.id}>
                          <td>
                            <strong>{k.kode}</strong> ({k.nama})
                          </td>
                          {hasil.detail_perhitungan.matriks_normalisasi[i].map((val, j) => (
                            <td key={j} className="num">
                              {formatNumber(val, 4)}
                            </td>
                          ))}
                          <td className="num">
                            <strong>{formatNumber(hasil.detail_perhitungan.bobot[i], 6)}</strong>
                          </td>
                          <td className="num">
                            {formatNumber(hasil.detail_perhitungan.rasio_konsistensi[i], 6)}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}
        </>
      )}
    </div>
  );
}
