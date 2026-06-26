<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Choose AI Model &mdash; AI Chatbot</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f5f5;
            color: #111827;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 20px;
        }

        .page-wrapper {
            width: 100%;
            max-width: 920px;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .header-icon {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            background: linear-gradient(135deg, #374151, #1f2937);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 20px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        }

        .header-title {
            font-size: 28px;
            font-weight: 700;
            color: #111827;
            letter-spacing: -0.4px;
            margin-bottom: 10px;
        }

        .header-subtitle {
            font-size: 15px;
            color: #6b7280;
            max-width: 480px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .models-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .model-card {
            background: #ffffff;
            border: 1.5px solid #e5e7eb;
            border-radius: 16px;
            padding: 24px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            gap: 14px;
            position: relative;
            overflow: hidden;
        }

        .model-card:hover {
            border-color: #9ca3af;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
            transform: translateY(-3px);
        }

        .model-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            opacity: 0;
            transition: opacity 0.2s;
        }
        .model-card:hover::before { opacity: 1; }
        .model-card.claude::before { background: linear-gradient(90deg, #c084fc, #818cf8); }
        .model-card.gemini::before { background: linear-gradient(90deg, #34d399, #3b82f6); }
        .model-card.groq::before   { background: linear-gradient(90deg, #fb923c, #f43f5e); }

        .model-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; flex-shrink: 0;
        }
        .claude .model-icon { background: rgba(192,132,252,0.12); border: 1px solid rgba(192,132,252,0.25); }
        .gemini .model-icon { background: rgba(52,211,153,0.12);  border: 1px solid rgba(52,211,153,0.25); }
        .groq   .model-icon { background: rgba(251,146,60,0.12);  border: 1px solid rgba(251,146,60,0.25); }

        .model-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 20px;
            font-size: 10px; font-weight: 600; letter-spacing: 0.3px;
        }
        .claude .model-badge { background: rgba(192,132,252,0.12); color: #7c3aed; border: 1px solid rgba(192,132,252,0.3); }
        .gemini .model-badge { background: rgba(52,211,153,0.12);  color: #059669; border: 1px solid rgba(52,211,153,0.3); }
        .groq   .model-badge { background: rgba(251,146,60,0.12);  color: #ea580c; border: 1px solid rgba(251,146,60,0.3); }

        .model-header {
            display: flex; align-items: center; justify-content: space-between;
        }

        .model-name {
            font-size: 17px; font-weight: 700; color: #111827;
        }

        .model-description {
            font-size: 13px; color: #6b7280; line-height: 1.6; flex: 1;
        }

        .model-features {
            display: flex; flex-direction: column; gap: 7px;
        }

        .feature {
            display: flex; align-items: center; gap: 8px;
            font-size: 12px; color: #4b5563;
        }

        .feature-dot {
            width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0;
        }
        .claude .feature-dot { background: #c084fc; }
        .gemini .feature-dot { background: #34d399; }
        .groq   .feature-dot { background: #fb923c; }

        .model-button {
            width: 100%; padding: 10px 16px; border: none; border-radius: 10px;
            font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s;
            margin-top: auto; font-family: 'Inter', sans-serif;
        }
        .claude .model-button { background: linear-gradient(135deg, #7c3aed, #6d28d9); color: white; }
        .gemini .model-button { background: linear-gradient(135deg, #059669, #0284c7); color: white; }
        .groq   .model-button { background: linear-gradient(135deg, #ea580c, #e11d48); color: white; }
        .model-button:hover { opacity: 0.9; transform: translateY(-1px); }
        .model-button:active { transform: scale(0.98); }

        .footer-note {
            text-align: center; margin-top: 28px;
            font-size: 12px; color: #9ca3af;
        }

        @media (max-width: 720px) {
            .models-grid { grid-template-columns: 1fr; }
            .header-title { font-size: 22px; }
        }
        @media (min-width: 480px) and (max-width: 720px) {
            .models-grid { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>
<div class="page-wrapper">

    <div class="header">
        <div class="header-icon">&#10022;</div>
        <div class="header-title">Choose Your AI Model</div>
        <div class="header-subtitle">
            Select which AI provider to use for this chat session. Each model has different strengths.
        </div>
    </div>

    <div class="models-grid">

        <!-- Claude -->
        <div class="model-card claude" onclick="selectProvider('claude')">
            <div class="model-header">
                <div class="model-icon">&#129504;</div>
                <span class="model-badge">AWS Bedrock</span>
            </div>
            <div class="model-name">Claude</div>
            <div class="model-description">
                Anthropic's advanced AI, excellent at deep reasoning, analysis, and long-form tasks.
            </div>
            <div class="model-features">
                <div class="feature"><span class="feature-dot"></span> 200K context window</div>
                <div class="feature"><span class="feature-dot"></span> File upload support</div>
                <div class="feature"><span class="feature-dot"></span> Strong at analysis &amp; writing</div>
            </div>
            <button type="button" class="model-button">Start with Claude &rarr;</button>
        </div>

        <!-- Gemini -->
        <div class="model-card gemini" onclick="selectProvider('gemini')">
            <div class="model-header">
                <div class="model-icon">&#127775;</div>
                <span class="model-badge">Google API</span>
            </div>
            <div class="model-name">Gemini</div>
            <div class="model-description">
                Google's multimodal AI with web search grounding and large context support.
            </div>
            <div class="model-features">
                <div class="feature"><span class="feature-dot"></span> 1M context window</div>
                <div class="feature"><span class="feature-dot"></span> Google Search grounding</div>
                <div class="feature"><span class="feature-dot"></span> Multimodal vision</div>
            </div>
            <button type="button" class="model-button">Start with Gemini &rarr;</button>
        </div>

        <!-- Groq -->
        <div class="model-card groq" onclick="selectProvider('groq')">
            <div class="model-header">
                <div class="model-icon">&#9889;</div>
                <span class="model-badge">Groq API</span>
            </div>
            <div class="model-name">Groq</div>
            <div class="model-description">
                Ultra-fast LLaMA inference via Groq's LPU hardware for near-instant responses.
            </div>
            <div class="model-features">
                <div class="feature"><span class="feature-dot"></span> Fastest inference speed</div>
                <div class="feature"><span class="feature-dot"></span> LLaMA 3.3 70B model</div>
                <div class="feature"><span class="feature-dot"></span> Great for quick tasks</div>
            </div>
            <button type="button" class="model-button">Start with Groq &rarr;</button>
        </div>

    </div>

    <div class="footer-note">
        You can switch providers anytime by starting a new chat session.
    </div>

</div>

<form id="provider-form" method="POST" action="{{ route('chat.store') }}" style="display:none">
    @csrf
    <input type="hidden" name="ai_provider" id="provider-input" value="">
</form>

<script>
    function selectProvider(provider) {
        document.getElementById('provider-input').value = provider;
        document.getElementById('provider-form').submit();
    }
</script>
</body>
</html>
