<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>7hillsTS &mdash; Your Engineering Partner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        /* ── Reset & base ─────────────────────────────────────────────── */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0
        }

        html {
            scroll-behavior: smooth
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #0a0c14;
            color: #e2e8f0;
            overflow-x: hidden
        }

        :root {
            --orange: #e87722;
            --orange-l: #f59340;
            --orange-d: #c4621a;
            --cyan: #48CAE4;
            --sky: #87CEEB;
            --dark: #0a0c14;
            --dark2: #0f1320;
            --dark3: #151b2e;
            --card: #1a2038;
            --card2: #1e2640;
            --border: #2a3450;
            --text: #e2e8f0;
            --text2: #94a3b8;
            --text3: #64748b;
        }

        /* ── NAV ──────────────────────────────────────────────────────── */
        nav {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: rgba(10, 12, 20, .85);
            backdrop-filter: blur(18px);
            border-bottom: 1px solid rgba(72, 202, 228, .15);
            height: 70px;
            display: flex;
            align-items: center;
            padding: 0 5%;
        }

        .nav-inner {
            max-width: 1280px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between
        }

        .nav-logo img {
            height: 40px;
            width: auto
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 36px;
            list-style: none
        }

        .nav-links a {
            color: var(--text2);
            text-decoration: none;
            font-size: .88rem;
            font-weight: 500;
            letter-spacing: .02em;
            transition: color .2s
        }

        .nav-links a:hover {
            color: var(--orange)
        }

        .nav-cta {
            background: linear-gradient(135deg, var(--orange), var(--orange-l));
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 10px 24px;
            font-size: .88rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            box-shadow: 0 4px 16px rgba(232, 119, 34, .4);
            transition: transform .2s, box-shadow .2s;
            letter-spacing: .02em
        }

        .nav-cta:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 24px rgba(232, 119, 34, .55)
        }

        /* ── HERO ─────────────────────────────────────────────────────── */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            padding: 120px 5% 80px;
            background: linear-gradient(160deg, #070910 0%, #0d1526 40%, #0f1a30 70%, #0a0c14 100%);
        }

        /* animated mesh background */
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 70% 40%, rgba(72, 202, 228, .09) 0%, transparent 60%),
                radial-gradient(ellipse 60% 80% at 20% 70%, rgba(232, 119, 34, .07) 0%, transparent 60%),
                radial-gradient(ellipse 40% 40% at 50% 10%, rgba(135, 206, 235, .06) 0%, transparent 50%);
            pointer-events: none;
        }

        /* grid lines */
        .hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(72, 202, 228, .04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(72, 202, 228, .04) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
        }

        .hero-inner {
            max-width: 1280px;
            margin: 0 auto;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 80px;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        /* left text */
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(72, 202, 228, .1);
            border: 1px solid rgba(72, 202, 228, .25);
            border-radius: 100px;
            padding: 6px 16px;
            margin-bottom: 24px;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--cyan);
        }

        .hero-badge span {
            width: 6px;
            height: 6px;
            background: var(--cyan);
            border-radius: 50%;
            animation: blink 1.8s ease-in-out infinite
        }

        @keyframes blink {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: .3
            }
        }

        h1.hero-title {
            font-size: clamp(2.4rem, 5vw, 3.8rem);
            font-weight: 900;
            line-height: 1.1;
            letter-spacing: -.03em;
            margin-bottom: 24px;
        }

        .hero-title .line1 {
            display: block;
            color: #f0f6ff
        }

        .hero-title .line2 {
            display: block;
            background: linear-gradient(135deg, var(--orange) 0%, var(--orange-l) 50%, var(--cyan) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text
        }

        .hero-title .line3 {
            display: block;
            color: var(--text2);
            font-weight: 300;
            font-size: .55em;
            margin-top: 10px;
            letter-spacing: .01em
        }

        .hero-desc {
            color: var(--text2);
            font-size: 1.05rem;
            line-height: 1.75;
            margin-bottom: 36px;
            max-width: 520px;
            font-weight: 400;
        }

        .hero-desc strong {
            color: var(--cyan);
            font-weight: 600
        }

        .hero-btns {
            display: flex;
            gap: 14px;
            flex-wrap: wrap
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--orange), var(--orange-l));
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            padding: 14px 32px;
            font-size: .95rem;
            font-weight: 700;
            box-shadow: 0 6px 24px rgba(232, 119, 34, .45);
            transition: transform .2s, box-shadow .2s;
            display: inline-flex;
            align-items: center;
            gap: 8px
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 32px rgba(232, 119, 34, .6)
        }

        .btn-secondary {
            background: transparent;
            color: var(--cyan);
            border: 1.5px solid rgba(72, 202, 228, .4);
            border-radius: 10px;
            padding: 14px 28px;
            font-size: .95rem;
            font-weight: 600;
            text-decoration: none;
            transition: all .2s;
            display: inline-flex;
            align-items: center;
            gap: 8px
        }

        .btn-secondary:hover {
            background: rgba(72, 202, 228, .08);
            border-color: var(--cyan)
        }

        /* right visual */
        .hero-visual {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center
        }

        .hero-card {
            background: rgba(26, 32, 56, .8);
            border: 1px solid rgba(72, 202, 228, .15);
            border-radius: 20px;
            padding: 32px;
            backdrop-filter: blur(12px);
            box-shadow: 0 24px 64px rgba(0, 0, 0, .5);
            width: 100%;
            max-width: 420px;
        }

        .hero-card-logo {
            text-align: center;
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border)
        }

        .hero-card-logo img {
            height: 52px;
            width: auto
        }

        .login-form-label {
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--text2);
            margin-bottom: 6px;
            display: block
        }

        .login-form-input {
            width: 100%;
            background: rgba(255, 255, 255, .05);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 11px 14px;
            color: #fff;
            font-size: .9rem;
            font-family: 'Inter', sans-serif;
            transition: border-color .2s;
            outline: none;
            margin-bottom: 14px;
        }

        .login-form-input:focus {
            border-color: var(--cyan)
        }

        .login-form-input::placeholder {
            color: var(--text3)
        }

        .login-form-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--orange), var(--orange-l));
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-size: .95rem;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            box-shadow: 0 4px 16px rgba(232, 119, 34, .4);
            transition: opacity .2s;
            margin-bottom: 14px
        }

        .login-form-btn:hover {
            opacity: .88
        }

        .login-divider {
            text-align: center;
            font-size: .75rem;
            color: var(--text3);
            margin: 2px 0 14px
        }

        .login-register {
            display: block;
            text-align: center;
            font-size: .8rem;
            color: var(--text2);
            text-decoration: none;
            padding: 9px;
            border: 1px solid var(--border);
            border-radius: 8px;
            transition: all .2s
        }

        .login-register:hover {
            border-color: var(--cyan);
            color: var(--cyan)
        }

        /* floating orbs */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(60px);
            pointer-events: none;
            animation: float 8s ease-in-out infinite
        }

        .orb1 {
            width: 300px;
            height: 300px;
            background: rgba(232, 119, 34, .12);
            top: -80px;
            right: -60px;
            animation-delay: 0s
        }

        .orb2 {
            width: 200px;
            height: 200px;
            background: rgba(72, 202, 228, .1);
            bottom: -60px;
            left: -40px;
            animation-delay: 3s
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0)
            }

            50% {
                transform: translateY(-20px)
            }
        }

        /* ── STATS BAR ────────────────────────────────────────────────── */
        .stats-bar {
            background: rgba(15, 19, 32, .95);
            border-top: 1px solid var(--border);
            border-bottom: 1px solid var(--border);
            padding: 28px 5%;
        }

        .stats-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            text-align: center
        }

        .stat-num {
            font-size: 2rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--orange), var(--cyan));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text
        }

        .stat-label {
            font-size: .78rem;
            color: var(--text2);
            font-weight: 500;
            margin-top: 3px
        }

        /* ── SERVICES ─────────────────────────────────────────────────── */
        .services {
            padding: 100px 5%;
            background: var(--dark2)
        }

        .section-header {
            text-align: center;
            margin-bottom: 64px
        }

        .section-tag {
            display: inline-block;
            background: rgba(232, 119, 34, .12);
            border: 1px solid rgba(232, 119, 34, .3);
            border-radius: 100px;
            padding: 5px 16px;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--orange);
            margin-bottom: 14px
        }

        .section-title {
            font-size: clamp(1.8rem, 4vw, 2.8rem);
            font-weight: 800;
            color: #f0f6ff;
            margin-bottom: 14px;
            letter-spacing: -.02em
        }

        .section-sub {
            font-size: 1rem;
            color: var(--text2);
            max-width: 560px;
            margin: 0 auto;
            line-height: 1.7
        }

        .services-grid {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px
        }

        .srv-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 32px 28px;
            transition: transform .25s, border-color .25s, box-shadow .25s;
            position: relative;
            overflow: hidden;
            cursor: default
        }

        .srv-card::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(232, 119, 34, .04) 0%, transparent 60%);
            opacity: 0;
            transition: opacity .25s
        }

        .srv-card:hover {
            transform: translateY(-4px);
            border-color: rgba(232, 119, 34, .35);
            box-shadow: 0 16px 48px rgba(0, 0, 0, .35)
        }

        .srv-card:hover::before {
            opacity: 1
        }

        .srv-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 1.6rem;
            background: linear-gradient(135deg, rgba(232, 119, 34, .15), rgba(72, 202, 228, .1));
            border: 1px solid rgba(232, 119, 34, .2)
        }

        .srv-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #f0f6ff;
            margin-bottom: 10px
        }

        .srv-desc {
            font-size: .85rem;
            color: var(--text2);
            line-height: 1.7
        }

        /* ── WHY US ───────────────────────────────────────────────────── */
        .whyus {
            padding: 100px 5%;
            background: var(--dark3)
        }

        .whyus-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 80px;
            align-items: center
        }

        .whyus-text .section-title {
            text-align: left
        }

        .whyus-text .section-sub {
            text-align: left;
            max-width: 100%;
            margin: 0 0 36px
        }

        .feature-list {
            display: flex;
            flex-direction: column;
            gap: 16px
        }

        .feature-item {
            display: flex;
            gap: 14px;
            align-items: flex-start
        }

        .feature-check {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            flex-shrink: 0;
            margin-top: 2px;
            background: linear-gradient(135deg, var(--orange), var(--orange-l));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .72rem;
            color: #fff;
            font-weight: 700
        }

        .feature-text strong {
            display: block;
            color: #f0f6ff;
            font-size: .9rem;
            margin-bottom: 2px
        }

        .feature-text span {
            color: var(--text2);
            font-size: .82rem;
            line-height: 1.6
        }

        /* right visual */
        .whyus-visual {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px
        }

        .wv-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 24px 20px;
            text-align: center;
            transition: border-color .2s
        }

        .wv-card:hover {
            border-color: rgba(72, 202, 228, .35)
        }

        .wv-icon {
            font-size: 2rem;
            margin-bottom: 10px
        }

        .wv-num {
            font-size: 1.8rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--orange), var(--cyan));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text
        }

        .wv-label {
            font-size: .76rem;
            color: var(--text2);
            margin-top: 3px
        }

        .wv-card.accent {
            background: linear-gradient(135deg, rgba(232, 119, 34, .1), rgba(72, 202, 228, .05));
            border-color: rgba(232, 119, 34, .25)
        }

        /* ── TOOLS / SCREENER PROMO ───────────────────────────────────── */
        .screener {
            padding: 100px 5%;
            background: var(--dark2)
        }

        .screener-inner {
            max-width: 1100px;
            margin: 0 auto
        }

        .screener-box {
            background: linear-gradient(135deg, rgba(232, 119, 34, .08) 0%, rgba(72, 202, 228, .06) 100%);
            border: 1px solid rgba(232, 119, 34, .25);
            border-radius: 24px;
            padding: 56px 60px;
            text-align: center;
            position: relative;
            overflow: hidden
        }

        .screener-box::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse 70% 70% at 50% 0%, rgba(232, 119, 34, .07), transparent);
            pointer-events: none
        }

        .screener-tag {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(232, 119, 34, .12);
            border: 1px solid rgba(232, 119, 34, .3);
            border-radius: 100px;
            padding: 5px 16px;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--orange);
            margin-bottom: 18px
        }

        .screener-title {
            font-size: clamp(1.6rem, 3.5vw, 2.5rem);
            font-weight: 800;
            color: #f0f6ff;
            margin-bottom: 14px;
            letter-spacing: -.02em
        }

        .screener-sub {
            color: var(--text2);
            font-size: 1rem;
            line-height: 1.7;
            max-width: 600px;
            margin: 0 auto 36px
        }

        .screener-features {
            display: flex;
            justify-content: center;
            gap: 32px;
            flex-wrap: wrap;
            margin-bottom: 36px
        }

        .sf-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: .85rem;
            color: var(--text2)
        }

        .sf-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--orange), var(--cyan))
        }

        /* ── FOOTER ───────────────────────────────────────────────────── */
        footer {
            background: #070910;
            border-top: 1px solid var(--border)
        }

        .footer-main {
            padding: 64px 5%;
            max-width: 1280px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 48px
        }

        .footer-brand img {
            height: 44px;
            width: auto;
            margin-bottom: 18px
        }

        .footer-brand p {
            font-size: .84rem;
            color: var(--text3);
            line-height: 1.7;
            max-width: 280px;
            margin-bottom: 20px
        }

        .social-links {
            display: flex;
            gap: 10px
        }

        .social-btn {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: .85rem;
            color: var(--text3);
            text-decoration: none;
            transition: all .2s
        }

        .social-btn:hover {
            border-color: var(--orange);
            color: var(--orange);
            background: rgba(232, 119, 34, .08)
        }

        .footer-col h4 {
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--orange);
            margin-bottom: 18px
        }

        .footer-col ul {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 10px
        }

        .footer-col a {
            color: var(--text3);
            text-decoration: none;
            font-size: .84rem;
            transition: color .2s;
            display: inline-flex;
            align-items: center;
            gap: 6px
        }

        .footer-col a:hover {
            color: var(--cyan)
        }

        .footer-col a::before {
            content: '›';
            opacity: .4;
            font-size: 1rem
        }

        .footer-bottom {
            background: #040508;
            border-top: 1px solid rgba(255, 255, 255, .05);
            padding: 20px 5%;
            text-align: center
        }

        .footer-bottom-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px
        }

        .footer-copy {
            font-size: .78rem;
            color: var(--text3)
        }

        .footer-copy span {
            color: var(--orange)
        }

        .footer-links {
            display: flex;
            gap: 20px
        }

        .footer-links a {
            font-size: .76rem;
            color: var(--text3);
            text-decoration: none;
            transition: color .2s
        }

        .footer-links a:hover {
            color: var(--cyan)
        }

        /* ── SCROLL TO TOP ────────────────────────────────────────────── */
        .scroll-top {
            position: fixed;
            bottom: 28px;
            right: 28px;
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--orange), var(--orange-l));
            border: none;
            color: #fff;
            font-size: 1rem;
            cursor: pointer;
            z-index: 999;
            box-shadow: 0 4px 16px rgba(232, 119, 34, .5);
            opacity: 0;
            transition: opacity .3s, transform .2s;
            display: flex;
            align-items: center;
            justify-content: center
        }

        .scroll-top.visible {
            opacity: 1
        }

        .scroll-top:hover {
            transform: translateY(-2px)
        }

        /* ── RESPONSIVE ───────────────────────────────────────────────── */
        @media(max-width:1024px) {
            .hero-inner {
                grid-template-columns: 1fr;
                gap: 48px
            }

            .hero-visual {
                display: none
            }

            .whyus-inner {
                grid-template-columns: 1fr;
                gap: 48px
            }

            .services-grid {
                grid-template-columns: 1fr 1fr
            }

            .footer-main {
                grid-template-columns: 1fr 1fr;
                gap: 36px
            }

            .stats-inner {
                grid-template-columns: repeat(2, 1fr)
            }
        }

        @media(max-width:640px) {
            .services-grid {
                grid-template-columns: 1fr
            }

            .nav-links {
                display: none
            }

            .footer-main {
                grid-template-columns: 1fr
            }

            .hero-btns {
                flex-direction: column
            }

            .screener-box {
                padding: 36px 24px
            }

            .stats-inner {
                grid-template-columns: repeat(2, 1fr)
            }

            .whyus-visual {
                grid-template-columns: 1fr
            }

            .footer-bottom-inner {
                flex-direction: column;
                text-align: center
            }
        }
    </style>
</head>

<body>

    <!-- ====== NAV ====== -->
    <nav>
        <div class="nav-inner">
            <a class="nav-logo" href="#"><img src="data:image/png;base64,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GN7tiiihpLhBRRshk5RpgY5p10I36uPSgIuiIgC9VoqzQXajrgCTTzsl0HPsuB/ovKiA0jjqyR4vwiaejnj237FRSyE96Tpu16iCR5VUMOWOMZKjknW6KJuv3R9THs9u4k/Ivlg/MC+YcphRx8lV0bT3sM2vefqkbx2bwpFUZx3N0ZFPZqON/S+Rzx5hosAri60cluulVb5nMdJTTPhe5ntSWkgka825eZei51ktwuNTXz7IlqZXSv2RoNpxJOnVvXnWQXH3PP4Pu/wsfzOUBzP9313+H/0hfzB2M7rhWGpit0NHI2oc1z+XY5xBGummjh0rk3251F5u9Rc6psbZqh208RghoOmm7UnoQHhV3dz97lq7x0+gxUipThDHN3wvQS0VvgopI5ZeVcZ2OcddAOZw3bkBz8c+7S9ePzemVxl6brWy3K51VwnaxstTK6V4YNGguOp015t68yA6eFrvNYr/AEl1hG0YH6ubrpttO5zfKCVfl8tllx/haJ0U4MbxylPUMGron84I+Qt/7FZwXXw1iS84eqDLa6x0TXHV8RG1G/tad3l4oDv3LK/FtLOWU9JDWx67pIpmjXyOIK9VlyoxHVyt9cHU9ui174ueJH+QNOnnIXQpM47m2MCqs1JK/nMcjmDzHVee55vXyeMsoaGjoyffnWRw7NdB5wVgHgzWwzbcMetVJQCRzpI5HTSyHV0jtRv6B2BQZe683e53mq9U3StmqpeAL3bmjoA4Adi8KyAtD5X+DG3/AAM30j1nhTKw5jXyzWKGz0tNb3U8TXNa6SN5do4knUhwHOeZAQ1ERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAXTwnDFU4ptNPURtkhlrYWSMcNQ5peAQfIuYiAvm7ZU4ZrHF9IaqgceaKTaZ5nanzFc+lydtLJQ6ou1ZLGD7VjGsJ8u9QHBd6vLavkG3avEQA0jFS/ZHk1UgxjerxDbi6G7V8Z04sqHj5isAnWI75YcA4dFDQshbO1hFNSNOrnOPvnc+nOSeKz9UTS1FRJPM8vlkeXvceLnE6kr8yyPlkdJK9z3uOrnOOpJ7V+VkBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREBfdXlnhe50cMzIJqGV8bSXU8mgJ0/FdqPNouWzJy2iTV95qyzoEbQfP/2VaYXu92pa2KCmulbBEfeRzua3zAqeXq73aO1PfHdK5jtn2zahwPzrAJoxmF8u7C8tcIWu747TtqaocOA6/kA15lQmJLtUXy+VV1qd0lQ/a2QdQ1vBrfIAAvJV1NTVzmerqJaiV3F8ry5x8pXxWQEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAf/Z" alt="7hillsTS"></a>
            <ul class="nav-links">
                <li><a href="#services">Services</a></li>
                <li><a href="#whyus">Why Us</a></li>
                <li><a href="#screener">ResumeVault</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>
            <a href="login.php" class="nav-cta">Login &rarr;</a>
        </div>
    </nav>

    <!-- ====== HERO ====== -->
    <section class="hero" id="home">
        <div class="orb orb1"></div>
        <div class="orb orb2"></div>
        <div class="hero-inner">

            <!-- Left: copy -->
            <div class="hero-text">
                <div class="hero-badge">
                    <span></span>
                    Trusted Engineering Partner Since 2012
                </div>
                <h1 class="hero-title">
                    <span class="line1">Powering India&rsquo;s</span>
                    <span class="line2">Engineering &amp; Staffing</span>
                    <span class="line3">with Technology &middot; Talent &middot; Trust</span>
                </h1>
                <p class="hero-desc">
                    7hillsTS delivers <strong>end-to-end engineering solutions</strong> &mdash; from precision
                    recruitment and workforce management to resume screening tools that protect
                    your organisation from Do-Not-Hire candidates.
                </p>
                <div class="hero-btns">
                    <a href="login.php" class="btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <rect x="3" y="11" width="18" height="11" rx="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                        Access ResumeVault
                    </a>
                    <a href="#services" class="btn-secondary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 8 16 12 12 16" />
                            <line x1="8" y1="12" x2="16" y2="12" />
                        </svg>
                        Explore Services
                    </a>
                </div>
            </div>

            <!-- Right: login card -->
            <div class="hero-visual">
                <div class="hero-card">
                    <div class="hero-card-logo">
                        <img src="data:image/png;base64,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GN7tiiihpLhBRRshk5RpgY5p10I36uPSgIuiIgC9VoqzQXajrgCTTzsl0HPsuB/ovKiA0jjqyR4vwiaejnj237FRSyE96Tpu16iCR5VUMOWOMZKjknW6KJuv3R9THs9u4k/Ivlg/MC+YcphRx8lV0bT3sM2vefqkbx2bwpFUZx3N0ZFPZqON/S+Rzx5hosAri60cluulVb5nMdJTTPhe5ntSWkgka825eZei51ktwuNTXz7IlqZXSv2RoNpxJOnVvXnWQXH3PP4Pu/wsfzOUBzP9313+H/0hfzB2M7rhWGpit0NHI2oc1z+XY5xBGummjh0rk3251F5u9Rc6psbZqh208RghoOmm7UnoQHhV3dz97lq7x0+gxUipThDHN3wvQS0VvgopI5ZeVcZ2OcddAOZw3bkBz8c+7S9ePzemVxl6brWy3K51VwnaxstTK6V4YNGguOp015t68yA6eFrvNYr/AEl1hG0YH6ubrpttO5zfKCVfl8tllx/haJ0U4MbxylPUMGron84I+Qt/7FZwXXw1iS84eqDLa6x0TXHV8RG1G/tad3l4oDv3LK/FtLOWU9JDWx67pIpmjXyOIK9VlyoxHVyt9cHU9ui174ueJH+QNOnnIXQpM47m2MCqs1JK/nMcjmDzHVee55vXyeMsoaGjoyffnWRw7NdB5wVgHgzWwzbcMetVJQCRzpI5HTSyHV0jtRv6B2BQZe683e53mq9U3StmqpeAL3bmjoA4Adi8KyAtD5X+DG3/AAM30j1nhTKw5jXyzWKGz0tNb3U8TXNa6SN5do4knUhwHOeZAQ1ERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAXTwnDFU4ptNPURtkhlrYWSMcNQ5peAQfIuYiAvm7ZU4ZrHF9IaqgceaKTaZ5nanzFc+lydtLJQ6ou1ZLGD7VjGsJ8u9QHBd6vLavkG3avEQA0jFS/ZHk1UgxjerxDbi6G7V8Z04sqHj5isAnWI75YcA4dFDQshbO1hFNSNOrnOPvnc+nOSeKz9UTS1FRJPM8vlkeXvceLnE6kr8yyPlkdJK9z3uOrnOOpJ7V+VkBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREBfdXlnhe50cMzIJqGV8bSXU8mgJ0/FdqPNouWzJy2iTV95qyzoEbQfP/2VaYXu92pa2KCmulbBEfeRzua3zAqeXq73aO1PfHdK5jtn2zahwPzrAJoxmF8u7C8tcIWu747TtqaocOA6/kA15lQmJLtUXy+VV1qd0lQ/a2QdQ1vBrfIAAvJV1NTVzmerqJaiV3F8ry5x8pXxWQEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAf/Z" alt="7hillsTS">
                    </div>
                    <label class="login-form-label">Username</label>
                    <input class="login-form-input" type="text" placeholder="Enter your username">
                    <label class="login-form-label">Password</label>
                    <input class="login-form-input" type="password" placeholder="Enter your password">
                    <button class="login-form-btn" onclick="window.location='login.php'">
                        Login to ResumeVault
                    </button>
                    <div class="login-divider">Don&rsquo;t have an account?</div>
                    <a href="login.php" class="login-register">Create Account &rarr;</a>
                    <p style="text-align:center;font-size:.7rem;color:var(--text3);margin-top:14px">
                        &#128274; Secure access &middot; Role-based dashboard
                    </p>
                </div>
            </div>

        </div>
    </section>

    <!-- ====== STATS BAR ====== -->
    <div class="stats-bar">
        <div class="stats-inner">
            <div>
                <div class="stat-num">25K+</div>
                <div class="stat-label">DNH Companies Screened</div>
            </div>
            <div>
                <div class="stat-num">500+</div>
                <div class="stat-label">Clients Served</div>
            </div>
            <div>
                <div class="stat-num">12+</div>
                <div class="stat-label">Years of Experience</div>
            </div>
            <div>
                <div class="stat-num">99.8%</div>
                <div class="stat-label">Match Accuracy</div>
            </div>
        </div>
    </div>

    <!-- ====== SERVICES ====== -->
    <section class="services" id="services">
        <div class="section-header">
            <div class="section-tag">What We Do</div>
            <h2 class="section-title">Engineering Solutions That Scale</h2>
            <p class="section-sub">Comprehensive staffing, screening and workforce management
                solutions built for India&rsquo;s engineering sector.</p>
        </div>
        <div class="services-grid">

            <div class="srv-card">
                <div class="srv-icon">&#128101;</div>
                <div class="srv-title">Engineering Recruitment</div>
                <p class="srv-desc">Specialised talent acquisition for mechanical, electrical, civil
                    and IT engineering roles. We source, screen and deliver the right fit &mdash; fast.</p>
            </div>

            <div class="srv-card">
                <div class="srv-icon">&#128196;</div>
                <div class="srv-title">ResumeVault Screener</div>
                <p class="srv-desc">AI-assisted resume screening against a live Do-Not-Hire blacklist
                    of 25,000+ companies. Strict and fuzzy matching in PDF and DOCX formats.</p>
            </div>

            <div class="srv-card">
                <div class="srv-icon">&#128188;</div>
                <div class="srv-title">Contract Staffing</div>
                <p class="srv-desc">Flexible contract workforce solutions for project-based and
                    seasonal engineering requirements. Payroll, compliance and management included.</p>
            </div>

            <div class="srv-card">
                <div class="srv-icon">&#127891;</div>
                <div class="srv-title">Training &amp; Upskilling</div>
                <p class="srv-desc">Domain-specific technical training programmes designed to bridge
                    the skill gap in engineering disciplines across Tier 1 and Tier 2 cities.</p>
            </div>

            <div class="srv-card">
                <div class="srv-icon">&#128202;</div>
                <div class="srv-title">Workforce Analytics</div>
                <p class="srv-desc">Real-time dashboards and reports on hiring pipeline, screening
                    outcomes and workforce performance metrics &mdash; all in one portal.</p>
            </div>

            <div class="srv-card">
                <div class="srv-icon">&#128274;</div>
                <div class="srv-title">Background Verification</div>
                <p class="srv-desc">Multi-layer employment history, address and reference verification
                    to protect your organisation from fraudulent candidates before onboarding.</p>
            </div>

        </div>
    </section>

    <!-- ====== WHY US ====== -->
    <section class="whyus" id="whyus">
        <div class="whyus-inner">

            <div class="whyus-text">
                <div class="section-tag">Why 7hillsTS</div>
                <h2 class="section-title">Built for Engineering.<br>Trusted by Industry.</h2>
                <p class="section-sub">We combine deep engineering domain expertise with
                    purpose-built technology to deliver staffing outcomes that matter.</p>
                <div class="feature-list">
                    <div class="feature-item">
                        <div class="feature-check">&#10003;</div>
                        <div class="feature-text">
                            <strong>Live DNH Blacklist Database</strong>
                            <span>25,000+ Do-Not-Hire company entries maintained and updated continuously by our compliance team.</span>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-check">&#10003;</div>
                        <div class="feature-text">
                            <strong>Strict &amp; Fuzzy Matching Engine</strong>
                            <span>Case-insensitive regex with NBSP handling, abbreviation dot-tolerance and flexible separators.</span>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-check">&#10003;</div>
                        <div class="feature-text">
                            <strong>PDF &amp; DOCX Support</strong>
                            <span>Full text extraction from all common resume formats including scanned PDFs via multi-layer fallback.</span>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-check">&#10003;</div>
                        <div class="feature-text">
                            <strong>Role-Based Access Control</strong>
                            <span>Super Admin, Admin and User roles with granular permissions across all screener features.</span>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-check">&#10003;</div>
                        <div class="feature-text">
                            <strong>GoDaddy Cloud Hosted</strong>
                            <span>Production-ready deployment on shared hosting with MySQL, secure SMTP and session management.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="whyus-visual">
                <div class="wv-card accent">
                    <div class="wv-icon">&#128269;</div>
                    <div class="wv-num">25K+</div>
                    <div class="wv-label">Blacklisted Companies</div>
                </div>
                <div class="wv-card">
                    <div class="wv-icon">&#9889;</div>
                    <div class="wv-num">&lt;2s</div>
                    <div class="wv-label">Scan Time per Resume</div>
                </div>
                <div class="wv-card">
                    <div class="wv-icon">&#127919;</div>
                    <div class="wv-num">99.8%</div>
                    <div class="wv-label">Match Accuracy</div>
                </div>
                <div class="wv-card accent">
                    <div class="wv-icon">&#128101;</div>
                    <div class="wv-num">3</div>
                    <div class="wv-label">Access Roles</div>
                </div>
            </div>

        </div>
    </section>

    <!-- ====== SCREENER PROMO ====== -->
    <section class="screener" id="screener">
        <div class="screener-inner">
            <div class="screener-box">
                <div class="screener-tag">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                    </svg>
                    ResumeVault Screener
                </div>
                <h2 class="screener-title">Screen Every Resume.<br>Protect Every Hire.</h2>
                <p class="screener-sub">Upload PDF or DOCX resumes and instantly detect if a candidate
                    has worked at any Do-Not-Hire blacklisted company &mdash; in strict or fuzzy match mode.</p>
                <div class="screener-features">
                    <div class="sf-item">
                        <div class="sf-dot"></div>PDF &amp; DOCX extraction
                    </div>
                    <div class="sf-item">
                        <div class="sf-dot"></div>25K+ company database
                    </div>
                    <div class="sf-item">
                        <div class="sf-dot"></div>Strict &amp; fuzzy matching
                    </div>
                    <div class="sf-item">
                        <div class="sf-dot"></div>Highlighted results
                    </div>
                    <div class="sf-item">
                        <div class="sf-dot"></div>CSV export
                    </div>
                </div>
                <a href="login.php" class="btn-primary" style="margin:0 auto">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <rect x="3" y="11" width="18" height="11" rx="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                    Login to Start Screening
                </a>
            </div>
        </div>
    </section>

    <!-- ====== FOOTER ====== -->
    <footer id="contact">
        <div class="footer-main">

            <div class="footer-brand">
                <img src="data:image/png;base64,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GN7tiiihpLhBRRshk5RpgY5p10I36uPSgIuiIgC9VoqzQXajrgCTTzsl0HPsuB/ovKiA0jjqyR4vwiaejnj237FRSyE96Tpu16iCR5VUMOWOMZKjknW6KJuv3R9THs9u4k/Ivlg/MC+YcphRx8lV0bT3sM2vefqkbx2bwpFUZx3N0ZFPZqON/S+Rzx5hosAri60cluulVb5nMdJTTPhe5ntSWkgka825eZei51ktwuNTXz7IlqZXSv2RoNpxJOnVvXnWQXH3PP4Pu/wsfzOUBzP9313+H/0hfzB2M7rhWGpit0NHI2oc1z+XY5xBGummjh0rk3251F5u9Rc6psbZqh208RghoOmm7UnoQHhV3dz97lq7x0+gxUipThDHN3wvQS0VvgopI5ZeVcZ2OcddAOZw3bkBz8c+7S9ePzemVxl6brWy3K51VwnaxstTK6V4YNGguOp015t68yA6eFrvNYr/AEl1hG0YH6ubrpttO5zfKCVfl8tllx/haJ0U4MbxylPUMGron84I+Qt/7FZwXXw1iS84eqDLa6x0TXHV8RG1G/tad3l4oDv3LK/FtLOWU9JDWx67pIpmjXyOIK9VlyoxHVyt9cHU9ui174ueJH+QNOnnIXQpM47m2MCqs1JK/nMcjmDzHVee55vXyeMsoaGjoyffnWRw7NdB5wVgHgzWwzbcMetVJQCRzpI5HTSyHV0jtRv6B2BQZe683e53mq9U3StmqpeAL3bmjoA4Adi8KyAtD5X+DG3/AAM30j1nhTKw5jXyzWKGz0tNb3U8TXNa6SN5do4knUhwHOeZAQ1ERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAXTwnDFU4ptNPURtkhlrYWSMcNQ5peAQfIuYiAvm7ZU4ZrHF9IaqgceaKTaZ5nanzFc+lydtLJQ6ou1ZLGD7VjGsJ8u9QHBd6vLavkG3avEQA0jFS/ZHk1UgxjerxDbi6G7V8Z04sqHj5isAnWI75YcA4dFDQshbO1hFNSNOrnOPvnc+nOSeKz9UTS1FRJPM8vlkeXvceLnE6kr8yyPlkdJK9z3uOrnOOpJ7V+VkBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREBfdXlnhe50cMzIJqGV8bSXU8mgJ0/FdqPNouWzJy2iTV95qyzoEbQfP/2VaYXu92pa2KCmulbBEfeRzua3zAqeXq73aO1PfHdK5jtn2zahwPzrAJoxmF8u7C8tcIWu747TtqaocOA6/kA15lQmJLtUXy+VV1qd0lQ/a2QdQ1vBrfIAAvJV1NTVzmerqJaiV3F8ry5x8pXxWQEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAEREAREQBERAf/Z" alt="7hillsTS">
                <p>Your trusted engineering and staffing partner. Delivering precision talent
                    solutions backed by technology and deep industry expertise since 2012.</p>
                <div class="social-links">
                    <a class="social-btn" href="#" title="LinkedIn">in</a>
                    <a class="social-btn" href="#" title="Twitter">&#120143;</a>
                    <a class="social-btn" href="#" title="Email">&#9993;</a>
                    <a class="social-btn" href="#" title="Phone">&#128222;</a>
                </div>
            </div>

            <div class="footer-col">
                <h4>Services</h4>
                <ul>
                    <li><a href="#services">Engineering Recruitment</a></li>
                    <li><a href="#services">Contract Staffing</a></li>
                    <li><a href="#services">Background Verification</a></li>
                    <li><a href="#services">Training &amp; Upskilling</a></li>
                    <li><a href="#services">Workforce Analytics</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>ResumeVault</h4>
                <ul>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="login.php">Register</a></li>
                    <li><a href="login.php">Reset Password</a></li>
                    <li><a href="#screener">How It Works</a></li>
                    <li><a href="#screener">Blacklist DB</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Contact</h4>
                <ul>
                    <li><a href="mailto:admin@7hills-manpower.com">admin@7hills-manpower.com</a></li>
                    <li><a href="https://7hills-manpower.com">7hills-manpower.com</a></li>
                    <li><a href="#contact">Hyderabad, India</a></li>
                    <li><a href="#contact">Support Hours: 9AM&ndash;6PM IST</a></li>
                </ul>
            </div>

        </div>

        <div class="footer-bottom">
            <div class="footer-bottom-inner">
                <div class="footer-copy">
                    &copy; 2025 <span>7hillsTS</span>. All rights reserved. Your Engineering Partner.
                </div>
                <div class="footer-links">
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                    <a href="login.php">Portal Login</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- ====== SCROLL TO TOP ====== -->
    <button class="scroll-top" id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" title="Back to top">
        &#8679;
    </button>

    <script>
        // Scroll-to-top visibility
        window.addEventListener('scroll', function() {
            var btn = document.getElementById('scrollTop');
            btn.classList.toggle('visible', window.scrollY > 400);
        });

        // Smooth active nav on scroll
        var sections = document.querySelectorAll('section[id],div[id]');
        var navLinks = document.querySelectorAll('.nav-links a');
        window.addEventListener('scroll', function() {
            var pos = window.scrollY + 120;
            sections.forEach(function(sec) {
                if (sec.offsetTop <= pos && sec.offsetTop + sec.offsetHeight > pos) {
                    navLinks.forEach(function(a) {
                        a.style.color = a.getAttribute('href') === '#' + sec.id ? 'var(--orange)' : '';
                    });
                }
            });
        }, {
            passive: true
        });
    </script>
</body>

</html>