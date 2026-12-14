import type { Config } from 'tailwindcss';

const config: Config = {
  content: ['./index.html', './src/**/*.{ts,tsx}'],
  theme: {
    extend: {
      colors: {
        canvas: '#F7F6F2',
        surface: '#FFFFFF',
        muted: '#EFECE5',
        'border-subtle': '#E4E2DC',
        'border-strong': '#CBC8BF',
        ink: {
          primary: '#111827',
          secondary: '#4B5563',
          muted: '#6B7280',
        },
        brand: {
          primary: '#0F3D5E',
          hover: '#0A2B43',
          soft: '#EBF3F9',
          bronze: '#9A6B2F',
          'bronze-soft': '#F7F1E7',
          navy: '#102437',
        },
        status: {
          ok: {
            fg: '#166534',
            bg: '#DCFCE7',
            bd: '#BBF7D0',
          },
          warn: {
            fg: '#92400E',
            bg: '#FEF3C7',
            bd: '#FDE68A',
          },
          danger: {
            fg: '#991B1B',
            bg: '#FEE2E2',
            bd: '#FECACA',
          },
        },
      },
      fontFamily: {
        display: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
        sans: ['Inter', 'system-ui', '-apple-system', 'sans-serif'],
        mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
      },
      borderRadius: {
        sm: '8px',
        md: '12px',
        lg: '14px',
      },
      boxShadow: {
        card: '0 1px 2px rgb(16 36 55 / 0.04), 0 1px 1px rgb(16 36 55 / 0.02)',
        elevated: '0 4px 12px rgb(16 36 55 / 0.06), 0 1px 3px rgb(16 36 55 / 0.04)',
      },
    },
  },
  plugins: [],
};

export default config;
