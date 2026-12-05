import React from 'react';

export default class ErrorBoundary extends React.Component {
  constructor(props) {
    super(props);
    this.state = { hasError: false };
  }

  static getDerivedStateFromError() {
    return { hasError: true };
  }

  componentDidCatch(error, errorInfo) {
    console.error('React gagal merender halaman:', error, errorInfo);
  }

  render() {
    if (!this.state.hasError) return this.props.children;

    return (
      <section role="alert" aria-live="assertive" style={{ padding: 24 }}>
        <h2>Halaman mengalami gangguan</h2>
        <p>Bagian halaman ini gagal ditampilkan. Muat ulang aplikasi untuk mencoba kembali.</p>
        <button type="button" className="btn btn-primary" onClick={() => window.location.reload()}>
          Muat Ulang Aplikasi
        </button>
      </section>
    );
  }
}
