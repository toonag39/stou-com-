import './bootstrap';

import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

const presentationRoot = document.getElementById('presentation-display');

if (presentationRoot) {
    const feedUrl = presentationRoot.dataset.feedUrl;
    const scene = document.getElementById('presentation-scene');
    const title = document.getElementById('presentation-title');
    const connectionIndicator = document.getElementById('connection-indicator');
    const connectionLabel = document.getElementById('connection-label');
    const serverTime = document.getElementById('server-time');
    const liveBar = document.getElementById('live-message-bar');
    const liveLevel = document.getElementById('live-message-level');
    const liveText = document.getElementById('live-message-text');

    let pollTimer = null;
    let clockTimer = null;
    let countdownTimer = null;
    let serverClockOffsetMs = 0;

    const thaiDate = new Intl.DateTimeFormat('th-TH', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Bangkok',
    });

    const timeOnly = new Intl.DateTimeFormat('th-TH', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Asia/Bangkok',
    });

    const clockTimeOnly = new Intl.DateTimeFormat('th-TH', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        timeZone: 'Asia/Bangkok',
    });

    const formatThaiDate = (value) => (value ? thaiDate.format(new Date(value)) : '-');
    const formatThaiTime = (value) => (value ? timeOnly.format(new Date(value)) : '-');

    const setConnection = (isOnline, label) => {
        connectionIndicator.classList.toggle('is-online', isOnline);
        connectionIndicator.classList.toggle('is-offline', !isOnline);
        connectionLabel.textContent = label;
    };

    const formatSeconds = (seconds) => {
        const safeSeconds = Math.max(0, Number(seconds) || 0);
        const hours = Math.floor(safeSeconds / 3600);
        const minutes = Math.floor((safeSeconds % 3600) / 60);
        const remainingSeconds = safeSeconds % 60;

        return [hours, minutes, remainingSeconds]
            .map((value) => String(value).padStart(2, '0'))
            .join(':');
    };

    const setClock = (isoString) => {
        const serverDate = isoString ? new Date(isoString) : new Date();
        serverClockOffsetMs = serverDate.getTime() - Date.now();

        clearInterval(clockTimer);
        clockTimer = setInterval(() => {
            serverTime.textContent = clockTimeOnly.format(currentServerTime());
        }, 1000);

        serverTime.textContent = clockTimeOnly.format(currentServerTime());
    };

    const currentServerTime = () => new Date(Date.now() + serverClockOffsetMs);

    const secondsUntil = (targetTime) => {
        if (!targetTime) {
            return 0;
        }

        return Math.ceil((new Date(targetTime).getTime() - currentServerTime().getTime()) / 1000);
    };

    const stopCountdown = () => {
        clearInterval(countdownTimer);
        countdownTimer = null;
    };

    const startCountdown = (targetTime, timeElement) => {
        const tick = () => {
            timeElement.textContent = formatSeconds(secondsUntil(targetTime));
        };

        stopCountdown();
        tick();
        countdownTimer = setInterval(tick, 1000);
    };

    const createText = (tag, className, text) => {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text ?? '';

        return element;
    };

    const renderEmpty = (heading, message) => {
        stopCountdown();
        scene.className = 'presentation-scene';
        scene.replaceChildren(
            createText('h1', 'presentation-empty-heading', heading),
            createText('p', 'presentation-empty-message', message),
        );
    };

    const renderInfoScene = (payload) => {
        stopCountdown();
        const exam = payload.exam_session;
        const wrapper = document.createElement('div');
        wrapper.className = 'presentation-info-grid';

        const main = document.createElement('div');
        main.className = 'presentation-info-main';
        main.append(
            createText('div', 'presentation-kicker', 'ข้อมูลการสอบออนไลน์'),
            createText('h1', 'presentation-display-title', exam.display_title),
            createText('p', 'presentation-display-subtitle', `${exam.exam_type} · ${exam.semester} · ปีการศึกษา ${exam.academic_year}`),
        );

        const details = document.createElement('div');
        details.className = 'presentation-detail-grid';
        [
            ['วันที่สอบ', formatThaiDate(exam.exam_date)],
            ['รอบสอบ', exam.round_name ?? '-'],
            ['เริ่มสอบ', formatThaiTime(exam.start_time)],
            ['สิ้นสุดสอบ', formatThaiTime(exam.end_time)],
            ['สิ้นสุดส่งข้อสอบ', formatThaiTime(exam.submission_end_time)],
            ['สถานะ', exam.status?.label ?? '-'],
        ].forEach(([label, value]) => {
            const item = document.createElement('div');
            item.className = 'presentation-detail-item';
            item.append(
                createText('div', 'presentation-detail-label', label),
                createText('div', 'presentation-detail-value', value),
            );
            details.append(item);
        });

        wrapper.append(main, details);
        scene.className = 'presentation-scene';
        scene.replaceChildren(wrapper);
    };

    const renderCountdownScene = (payload, kind) => {
        const exam = payload.exam_session;
        const countdown = payload.countdown ?? {};
        const isSubmission = kind === 'submission_countdown';
        const seconds = isSubmission
            ? countdown.seconds_until_submission_end
            : countdown.seconds_until_exam_end;
        const titleText = isSubmission
            ? 'เวลาคงเหลือในการส่งข้อสอบ'
            : 'เวลาคงเหลือในการสอบ';
        const targetTime = isSubmission ? exam.submission_end_time : exam.end_time;
        const countdownMessages = isSubmission
            ? (payload.submission_countdown_messages ?? [])
            : (payload.exam_countdown_messages ?? []);

        const wrapper = document.createElement('div');
        const timeElement = createText('div', 'presentation-countdown-time', formatSeconds(seconds));
        const targetLabel = createText('p', 'presentation-display-subtitle', `เป้าหมายเวลา ${formatThaiTime(targetTime)}`);
        wrapper.className = 'presentation-countdown';
        wrapper.append(
            createText('div', 'presentation-kicker', exam.display_title),
            createText('h1', 'presentation-countdown-title', titleText),
            timeElement,
            createText('div', 'presentation-countdown-labels', 'ชั่วโมง : นาที : วินาที'),
            targetLabel,
        );

        if (countdownMessages.length > 0) {
            const messageList = document.createElement('div');
            messageList.className = 'presentation-countdown-messages';

            countdownMessages.forEach((message) => {
                const messageItem = document.createElement('div');
                messageItem.className = `presentation-countdown-message level-${message.level ?? 'notice'}`;
                messageItem.style.textAlign = message.text_align ?? 'center';

                const messageBody = createText('div', 'presentation-countdown-message-body', message.body);
                messageBody.style.fontSize = `${message.font_size ?? 34}px`;

                messageItem.append(
                    createText('div', 'presentation-countdown-message-title', message.title),
                    messageBody,
                );
                messageList.append(messageItem);
            });

            wrapper.append(messageList);
        }

        scene.className = 'presentation-scene';
        scene.replaceChildren(wrapper);
        startCountdown(targetTime, timeElement);
    };

    const renderContactScene = (payload) => {
        stopCountdown();
        const exam = payload.exam_session;
        const contactChannels = payload.contact_channels ?? [];
        const wrapper = document.createElement('div');
        wrapper.className = 'presentation-contact';
        wrapper.append(
            createText('div', 'presentation-kicker', exam.display_title),
            createText('h1', 'presentation-display-title', 'ช่องทางติดต่อศูนย์ควบคุม'),
        );

        const grid = document.createElement('div');
        grid.className = 'presentation-contact-grid';

        if (contactChannels.length === 0) {
            const item = document.createElement('div');
            item.className = 'presentation-contact-item';
            item.append(
                createText('div', 'presentation-detail-label', 'ยังไม่มีข้อมูล'),
                createText('div', 'presentation-contact-value', 'โปรดกำหนดช่องทางติดต่อจากศูนย์ควบคุม'),
            );
            grid.append(item);
        }

        contactChannels.forEach((contactChannel) => {
            const item = document.createElement('div');
            item.className = 'presentation-contact-item';

            const content = document.createElement('div');
            content.append(
                createText('div', 'presentation-detail-label', contactChannel.label),
                createText('div', 'presentation-contact-value', contactChannel.value),
                createText('div', 'presentation-contact-type', contactChannel.type),
            );
            item.append(content);

            if (contactChannel.qr_image_url) {
                const qr = document.createElement('img');
                qr.src = contactChannel.qr_image_url;
                qr.alt = contactChannel.label;
                qr.className = 'presentation-contact-qr';
                item.append(qr);
            }

            grid.append(item);
        });

        wrapper.append(grid);
        scene.className = 'presentation-scene';
        scene.replaceChildren(wrapper);
    };

    const renderTextAnnouncementScene = (payload) => {
        stopCountdown();
        const announcement = payload.announcement;

        if (!announcement) {
            renderEmpty('ยังไม่มีประกาศข้อความ', 'โปรดสร้างหรือเปิดใช้งานประกาศข้อความจากศูนย์ควบคุม');
            return;
        }

        const announcements = announcement.announcements?.length
            ? announcement.announcements
            : [announcement];

        const wrapper = document.createElement('div');
        wrapper.className = 'presentation-announcement';

        announcements.forEach((item) => {
            const itemWrapper = document.createElement('section');
            itemWrapper.className = `presentation-announcement-item level-${item.level ?? 'notice'}`;
            itemWrapper.style.textAlign = item.text_align ?? 'center';

            const body = createText('div', 'presentation-announcement-body', item.body);
            body.style.fontSize = `${item.font_size ?? 56}px`;

            if (item.font_family) {
                body.style.fontFamily = item.font_family;
            }

            itemWrapper.append(
                createText('div', 'presentation-kicker', item.title),
                body,
            );
            wrapper.append(itemWrapper);
        });

        scene.className = 'presentation-scene';
        scene.replaceChildren(wrapper);
    };

    const renderImageAnnouncementScene = (payload) => {
        stopCountdown();
        const announcement = payload.announcement;

        if (!announcement) {
            renderEmpty('ยังไม่มีประกาศรูปภาพ', 'โปรดอัปโหลดหรือเปิดใช้งานประกาศรูปภาพจากศูนย์ควบคุม');
            return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'presentation-image-announcement';

        const image = document.createElement('img');
        image.src = announcement.image_url;
        image.alt = announcement.title ?? 'ประกาศรูปภาพ';
        image.className = `presentation-image-announcement-media mode-${announcement.display_mode ?? 'fit'}`;

        wrapper.append(
            createText('div', 'presentation-kicker', announcement.title),
            image,
        );

        scene.className = 'presentation-scene';
        scene.replaceChildren(wrapper);
    };

    const renderEmergencyScene = (payload) => {
        stopCountdown();
        const message = payload.live_message?.message ?? 'โปรดติดตามประกาศจากศูนย์ควบคุม';
        const wrapper = document.createElement('div');
        wrapper.className = 'presentation-emergency';
        wrapper.append(
            createText('div', 'presentation-emergency-label', 'ฉุกเฉิน'),
            createText('h1', 'presentation-emergency-title', message),
            createText('p', 'presentation-emergency-note', 'ให้เจ้าหน้าที่ทุกจุดปฏิบัติตามคำสั่งจากศูนย์ควบคุมทันที'),
        );

        scene.className = 'presentation-scene is-emergency';
        scene.replaceChildren(wrapper);
    };

    const renderScene = (payload) => {
        if (payload.status !== 'ok') {
            title.textContent = 'ยังไม่มีรอบสอบที่พร้อมแสดงผล';
            renderEmpty('ยังไม่มีรอบสอบ', 'โปรดสร้างหรือเลือกรอบสอบจากศูนย์ควบคุม');
            return;
        }

        title.textContent = payload.exam_session.display_title;

        const sceneType = payload.current_scene?.scene_type?.value;

        if (payload.display_state?.mode?.value === 'emergency' || sceneType === 'emergency') {
            renderEmergencyScene(payload);
            return;
        }

        if (sceneType === 'exam_countdown') {
            renderCountdownScene(payload, 'exam_countdown');
            return;
        }

        if (sceneType === 'submission_countdown') {
            renderCountdownScene(payload, 'submission_countdown');
            return;
        }

        if (sceneType === 'text_announcement') {
            renderTextAnnouncementScene(payload);
            return;
        }

        if (sceneType === 'image_announcement') {
            renderImageAnnouncementScene(payload);
            return;
        }

        if (sceneType === 'contact_channels') {
            renderContactScene(payload);
            return;
        }

        renderInfoScene(payload);
    };

    const renderLiveMessage = (liveMessage) => {
        if (!liveMessage) {
            liveBar.className = 'presentation-live-bar is-hidden';
            liveLevel.textContent = '';
            liveText.textContent = '';
            return;
        }

        liveBar.className = `presentation-live-bar level-${liveMessage.level?.value ?? 'information'}`;
        liveLevel.textContent = liveMessage.level?.label ?? 'ประกาศ';
        liveText.textContent = liveMessage.message;
    };

    const poll = async () => {
        try {
            const response = await fetch(feedUrl, {
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();
            setClock(payload.server_time);
            setConnection(true, 'เชื่อมต่อแล้ว');
            renderScene(payload);
            renderLiveMessage(payload.live_message);

            clearTimeout(pollTimer);
            pollTimer = setTimeout(poll, (payload.polling_interval_seconds ?? 3) * 1000);
        } catch (error) {
            setConnection(false, 'การเชื่อมต่อขัดข้อง');
            clearTimeout(pollTimer);
            pollTimer = setTimeout(poll, 3000);
        }
    };

    poll();
}

const viewerRoot = document.getElementById('viewer-portal');

if (viewerRoot) {
    const feedUrl = viewerRoot.dataset.feedUrl;
    const viewerToken = viewerRoot.dataset.viewerToken;
    const connection = document.getElementById('viewer-connection');
    const status = document.getElementById('viewer-status');
    const audio = document.getElementById('viewer-audio');
    const serverTime = document.getElementById('viewer-server-time');
    const examInfo = document.getElementById('viewer-exam-info');
    const examCountdown = document.getElementById('viewer-exam-countdown');
    const submissionCountdown = document.getElementById('viewer-submission-countdown');
    const liveMessage = document.getElementById('viewer-live-message');
    const liveLevel = document.getElementById('viewer-live-level');
    const liveText = document.getElementById('viewer-live-text');
    const announcementsPanel = document.getElementById('viewer-announcements');
    const textAnnouncements = document.getElementById('viewer-text-announcements');
    const imageAnnouncements = document.getElementById('viewer-image-announcements');
    const audioUnlockButton = document.getElementById('viewer-audio-unlock');
    const audioUnlockStatus = document.getElementById('viewer-audio-unlock-status');
    const voiceReplayButton = document.getElementById('viewer-voice-replay');
    let clockTimer = null;
    let countdownTimer = null;
    let lastVoiceBroadcastId = null;
    let playingVoiceBroadcastId = null;
    let pendingVoiceBroadcast = null;
    let speechUnlocked = localStorage.getItem('stouViewerSpeechUnlocked') === 'true';
    let audioContext = null;
    let speechVoices = [];
    let speechVoicesPromise = null;
    let serverClockOffsetMs = 0;

    const formatSeconds = (seconds) => {
        const safeSeconds = Math.max(0, Number(seconds) || 0);
        const hours = Math.floor(safeSeconds / 3600);
        const minutes = Math.floor((safeSeconds % 3600) / 60);
        const remainingSeconds = safeSeconds % 60;

        return [hours, minutes, remainingSeconds]
            .map((value) => String(value).padStart(2, '0'))
            .join(':');
    };

    const setConnection = (label, className) => {
        connection.className = `badge ${className}`;
        connection.textContent = label;
    };

    const setAudioUnlockStatus = (message, className = 'text-secondary') => {
        if (!audioUnlockStatus) {
            return;
        }

        audioUnlockStatus.className = `small mt-2 ${className}`;
        audioUnlockStatus.textContent = message;
    };

    const setSpeechUnlocked = (isUnlocked) => {
        speechUnlocked = isUnlocked;
        localStorage.setItem('stouViewerSpeechUnlocked', isUnlocked ? 'true' : 'false');

        if (audioUnlockButton) {
            audioUnlockButton.classList.toggle('btn-eccc-primary', !isUnlocked);
            audioUnlockButton.classList.toggle('btn-outline-success', isUnlocked);
        }
    };

    const ensureAudioContext = async () => {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;

        if (!AudioContextClass) {
            return null;
        }

        audioContext ??= new AudioContextClass();

        if (audioContext.state === 'suspended') {
            await audioContext.resume();
        }

        return audioContext;
    };

    const playBeep = async (frequency = 880, durationMs = 180) => {
        const context = await ensureAudioContext();

        if (!context) {
            return false;
        }

        const oscillator = context.createOscillator();
        const gain = context.createGain();
        const now = context.currentTime;

        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(frequency, now);
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(0.2, now + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + (durationMs / 1000));

        oscillator.connect(gain);
        gain.connect(context.destination);
        oscillator.start(now);
        oscillator.stop(now + (durationMs / 1000) + 0.02);

        return true;
    };

    const currentServerTime = () => new Date(Date.now() + serverClockOffsetMs);

    const setViewerClock = (isoString) => {
        const serverDate = isoString ? new Date(isoString) : new Date();
        serverClockOffsetMs = serverDate.getTime() - Date.now();

        clearInterval(clockTimer);
        clockTimer = setInterval(() => {
            serverTime.textContent = currentServerTime().toLocaleTimeString('th-TH');
        }, 1000);

        serverTime.textContent = currentServerTime().toLocaleTimeString('th-TH');
    };

    const secondsUntil = (targetTime) => {
        if (!targetTime) {
            return 0;
        }

        return Math.ceil((new Date(targetTime).getTime() - currentServerTime().getTime()) / 1000);
    };

    const stopCountdown = () => {
        clearInterval(countdownTimer);
        countdownTimer = null;
    };

    const startCountdowns = (exam) => {
        if (!exam) {
            stopCountdown();
            examCountdown.textContent = '--:--:--';
            submissionCountdown.textContent = '--:--:--';
            return;
        }

        const tick = () => {
            examCountdown.textContent = formatSeconds(secondsUntil(exam.end_time));
            submissionCountdown.textContent = formatSeconds(secondsUntil(exam.submission_end_time));
        };

        stopCountdown();
        tick();
        countdownTimer = setInterval(tick, 1000);
    };

    const createViewerText = (tag, className, text) => {
        const element = document.createElement(tag);
        element.className = className;
        element.textContent = text ?? '';

        return element;
    };

    const renderViewerAnnouncements = (payload) => {
        if (!announcementsPanel || !textAnnouncements || !imageAnnouncements) {
            return;
        }

        const activeTextAnnouncements = payload.text_announcements ?? [];
        const activeImageAnnouncements = payload.image_announcements ?? [];
        const hasAnnouncements = activeTextAnnouncements.length > 0 || activeImageAnnouncements.length > 0;

        announcementsPanel.classList.toggle('is-hidden', !hasAnnouncements);
        textAnnouncements.replaceChildren();
        imageAnnouncements.replaceChildren();

        activeTextAnnouncements.forEach((announcement) => {
            const item = document.createElement('article');
            item.className = `viewer-announcement-item level-${announcement.level ?? 'notice'}`;
            item.style.textAlign = announcement.text_align ?? 'left';

            const body = createViewerText('div', 'viewer-announcement-body', announcement.body);

            if (announcement.font_family) {
                body.style.fontFamily = announcement.font_family;
            }

            item.append(
                createViewerText('div', 'viewer-announcement-title', announcement.title),
                body,
            );
            textAnnouncements.append(item);
        });

        activeImageAnnouncements.forEach((announcement) => {
            const item = document.createElement('article');
            item.className = 'viewer-image-announcement-item';

            const image = document.createElement('img');
            image.src = announcement.image_url;
            image.alt = announcement.title ?? 'ประกาศรูปภาพ';
            image.className = `viewer-image-announcement-media mode-${announcement.display_mode ?? 'fit'}`;
            image.loading = 'lazy';

            item.append(
                image,
                createViewerText('div', 'viewer-announcement-title', announcement.title),
            );
            imageAnnouncements.append(item);
        });
    };

    const renderViewer = (payload) => {
        const viewer = payload.viewer_session;
        const exam = payload.exam_session;

        status.textContent = viewer?.status?.label ?? '-';
        audio.textContent = viewer?.audio_enabled ? 'พร้อมใช้งาน' : 'ยังไม่เปิดใช้งาน';
        setViewerClock(payload.server_time);

        if (exam) {
            examInfo.innerHTML = `
                <div><span>รอบสอบ</span><strong>${exam.display_title}</strong></div>
                <div><span>สถานะ</span><strong>${exam.status?.label ?? '-'}</strong></div>
                <div><span>เริ่มสอบ</span><strong>${new Date(exam.start_time).toLocaleString('th-TH')}</strong></div>
                <div><span>สิ้นสุดสอบ</span><strong>${new Date(exam.end_time).toLocaleString('th-TH')}</strong></div>
            `;
        }

        startCountdowns(exam);

        if (payload.live_message) {
            liveMessage.className = `viewer-live-message level-${payload.live_message.level?.value ?? 'information'}`;
            liveLevel.textContent = payload.live_message.level?.label ?? 'ประกาศ';
            liveText.textContent = payload.live_message.message;
        } else {
            liveMessage.className = 'viewer-live-message is-hidden';
            liveLevel.textContent = '';
            liveText.textContent = '';
        }

        renderViewerAnnouncements(payload);
        maybePlayVoiceBroadcast(payload.voice_broadcast);
    };

    const recordVoicePlayback = async (voiceBroadcast, playbackStatus, errorMessage = null) => {
        if (!voiceBroadcast?.playback_url) {
            return;
        }

        try {
            await fetch(voiceBroadcast.playback_url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    ...(viewerToken ? { Authorization: `Bearer ${viewerToken}` } : {}),
                },
                body: JSON.stringify({
                    playback_status: playbackStatus,
                    error_message: errorMessage,
                }),
            });
        } catch (error) {
            // Playback logging must not interrupt the viewer screen.
        }
    };

    const wait = (milliseconds) => new Promise((resolve) => window.setTimeout(resolve, milliseconds));

    const supportsSpeechSynthesis = () => window.speechSynthesis && window.SpeechSynthesisUtterance;

    const loadSpeechVoices = () => {
        if (!supportsSpeechSynthesis()) {
            return Promise.resolve([]);
        }

        const currentVoices = window.speechSynthesis.getVoices();

        if (currentVoices.length > 0) {
            speechVoices = currentVoices;
            return Promise.resolve(currentVoices);
        }

        speechVoicesPromise ??= new Promise((resolve) => {
            let settled = false;
            const finish = () => {
                if (settled) {
                    return;
                }

                settled = true;
                speechVoices = window.speechSynthesis.getVoices();
                resolve(speechVoices);
            };

            window.speechSynthesis.addEventListener?.('voiceschanged', finish, { once: true });
            window.setTimeout(finish, 1200);
        });

        return speechVoicesPromise;
    };

    const pickSpeechVoice = () => speechVoices.find((voice) => voice.lang?.toLowerCase().startsWith('th'))
        ?? speechVoices.find((voice) => voice.lang?.toLowerCase().startsWith('en'))
        ?? speechVoices[0]
        ?? null;

    const createSpeechUtterance = (text, options = {}) => {
        const utterance = new SpeechSynthesisUtterance(text);
        const voice = pickSpeechVoice();

        if (voice) {
            utterance.voice = voice;
            utterance.lang = voice.lang || 'th-TH';
        } else {
            utterance.lang = 'th-TH';
        }

        utterance.rate = Number(options.speech_rate ?? 0.95);
        utterance.pitch = Number(options.speech_pitch ?? 1);
        utterance.volume = 1;

        return utterance;
    };

    const speakUtterance = async (utterance, handlers = {}) => {
        await ensureAudioContext();
        await loadSpeechVoices();

        let started = false;
        let settled = false;

        return new Promise((resolve, reject) => {
            const finish = (callback) => {
                if (settled) {
                    return;
                }

                settled = true;
                window.clearTimeout(timeout);
                callback();
            };

            const timeout = window.setTimeout(() => {
                if (!started) {
                    const error = new Error('speech synthesis did not start');
                    window.speechSynthesis.cancel();
                    finish(() => {
                        handlers.onerror?.(error);
                        reject(error);
                    });
                }
            }, 5000);

            utterance.onstart = () => {
                if (settled) {
                    return;
                }

                started = true;
                handlers.onstart?.();
            };

            utterance.onend = () => {
                finish(() => {
                    handlers.onend?.();
                    resolve();
                });
            };

            utterance.onerror = (event) => {
                finish(() => {
                    handlers.onerror?.(event);
                    reject(event);
                });
            };

            window.speechSynthesis.cancel();
            window.speechSynthesis.resume?.();
            window.setTimeout(() => {
                window.speechSynthesis.resume?.();
                window.speechSynthesis.speak(utterance);
            }, 150);
        });
    };

    const prepareSpeechAfterBeep = async (frequency, durationMs) => {
        await playBeep(frequency, durationMs);
        await wait(durationMs + 120);

        if (supportsSpeechSynthesis()) {
            window.speechSynthesis.cancel();
            window.speechSynthesis.resume?.();
        }
    };

    const playVoiceAudioBroadcast = async (voiceBroadcast) => new Promise((resolve, reject) => {
        const player = new Audio(voiceBroadcast.audio_url);
        let started = false;

        player.preload = 'auto';

        const fail = (error) => {
            player.pause();
            reject(error instanceof Error ? error : new Error('audio playback failed'));
        };

        player.addEventListener('play', () => {
            started = true;
            lastVoiceBroadcastId = voiceBroadcast.id;
            setAudioUnlockStatus('กำลังเล่นไฟล์เสียงประกาศ', 'text-success');
        }, { once: true });

        player.addEventListener('ended', () => {
            setAudioUnlockStatus('เล่นเสียงประกาศล่าสุดแล้ว', 'text-success');
            recordVoicePlayback(voiceBroadcast, 'played');
            resolve();
        }, { once: true });

        player.addEventListener('error', () => {
            fail(new Error(player.error?.message || 'audio file playback failed'));
        }, { once: true });

        player.play()
            .then(() => {
                window.setTimeout(() => {
                    if (!started) {
                        fail(new Error('audio playback did not start'));
                    }
                }, 3000);
            })
            .catch(fail);
    });

    const unlockSpeech = async () => {
        try {
            await prepareSpeechAfterBeep(880, 220);
            setSpeechUnlocked(true);
            setAudioUnlockStatus('ได้ยินเสียงทดสอบแล้ว กำลังทดสอบเสียงพูดต่อ', 'text-success');
        } catch (error) {
            setSpeechUnlocked(false);
            setAudioUnlockStatus('browser ยังไม่อนุญาตเสียง กรุณากดปุ่มอีกครั้ง', 'text-danger');
            return;
        }

        if (!supportsSpeechSynthesis()) {
            setSpeechUnlocked(true);
            setAudioUnlockStatus('ได้ยินเสียงเตือนแล้ว browser นี้ไม่รองรับอ่านข้อความ แต่เล่นไฟล์เสียงประกาศได้', 'text-warning');

            if (pendingVoiceBroadcast?.audio_url && pendingVoiceBroadcast.id !== lastVoiceBroadcastId) {
                window.setTimeout(() => maybePlayVoiceBroadcast(pendingVoiceBroadcast, true), 250);
            }

            return;
        }

        await loadSpeechVoices();
        const utterance = createSpeechUtterance('ทดสอบเสียงประกาศ');
        const voice = pickSpeechVoice();

        try {
            await speakUtterance(utterance, {
                onstart: () => {
                    setSpeechUnlocked(true);
                    setAudioUnlockStatus(
                        voice
                            ? `กำลังทดสอบเสียงพูด (${voice.name})`
                            : 'กำลังทดสอบเสียงพูด',
                        'text-success',
                    );
                },
                onend: () => {
                    setSpeechUnlocked(true);
                    setAudioUnlockStatus('ทดสอบเสียงสำเร็จ พร้อมรับเสียงประกาศ', 'text-success');

                    if (pendingVoiceBroadcast && pendingVoiceBroadcast.id !== lastVoiceBroadcastId) {
                        window.setTimeout(() => maybePlayVoiceBroadcast(pendingVoiceBroadcast, true), 250);
                    }
                },
            });
        } catch (error) {
            setSpeechUnlocked(true);
            setAudioUnlockStatus(
                `ได้ยินเสียงเตือนแล้ว แต่เสียงอ่านข้อความยังไม่เริ่ม: ${error.error ?? error.message ?? 'browser ปฏิเสธการอ่านข้อความ'}`,
                'text-warning',
            );
        }
    };

    const maybePlayVoiceBroadcast = async (voiceBroadcast, force = false) => {
        if (!voiceBroadcast || (!force && voiceBroadcast.id === lastVoiceBroadcastId)) {
            return;
        }

        if (voiceBroadcast.id === playingVoiceBroadcastId) {
            return;
        }

        playingVoiceBroadcastId = voiceBroadcast.id;
        pendingVoiceBroadcast = voiceBroadcast;

        if (!speechUnlocked && audioUnlockButton) {
            playingVoiceBroadcastId = null;
            setAudioUnlockStatus('มีเสียงประกาศรอเล่น กรุณากดเปิด/ทดสอบเสียงประกาศ', 'text-warning');
            return;
        }

        if (voiceBroadcast.audio_url) {
            try {
                await playVoiceAudioBroadcast(voiceBroadcast);
            } catch (error) {
                lastVoiceBroadcastId = null;
                setAudioUnlockStatus(
                    `เล่นไฟล์เสียงประกาศไม่ได้: ${error.message ?? 'audio playback failed'} กรุณากดเล่นเสียงประกาศล่าสุดอีกครั้ง`,
                    'text-warning',
                );
                recordVoicePlayback(voiceBroadcast, 'failed', error.message ?? 'audio playback failed');
            } finally {
                playingVoiceBroadcastId = null;
            }

            return;
        }

        if (!supportsSpeechSynthesis()) {
            playingVoiceBroadcastId = null;
            playBeep(660, 240).catch(() => {});
            recordVoicePlayback(voiceBroadcast, 'failed', 'speech synthesis is not supported');
            setAudioUnlockStatus('เล่นเสียงเตือนแล้ว แต่ browser นี้ไม่รองรับเสียงอ่านข้อความ', 'text-warning');
            return;
        }

        try {
            await prepareSpeechAfterBeep(660, 160);
            await loadSpeechVoices();
            const voice = pickSpeechVoice();
            const utterance = createSpeechUtterance(voiceBroadcast.message_text, voiceBroadcast);

            await speakUtterance(utterance, {
                onstart: () => {
                    lastVoiceBroadcastId = voiceBroadcast.id;
                    setAudioUnlockStatus(
                        voice
                            ? `กำลังเล่นเสียงประกาศ (${voice.name})`
                            : 'กำลังเล่นเสียงประกาศ',
                        'text-success',
                    );
                },
                onend: () => {
                    setAudioUnlockStatus('เล่นเสียงประกาศล่าสุดแล้ว', 'text-success');
                    recordVoicePlayback(voiceBroadcast, 'played');
                },
            });
        } catch (error) {
            lastVoiceBroadcastId = null;
            setSpeechUnlocked(true);
            setAudioUnlockStatus(
                `เล่นเสียงเตือนแล้ว แต่เสียงอ่านข้อความยังไม่เริ่ม: ${error.error ?? error.message ?? 'speech synthesis failed'} กรุณากดเล่นเสียงประกาศล่าสุดอีกครั้ง`,
                'text-warning',
            );
            recordVoicePlayback(
                voiceBroadcast,
                'failed',
                error.error ?? error.message ?? 'speech synthesis failed',
            );
        } finally {
            playingVoiceBroadcastId = null;
        }
    };

    if (audioUnlockButton) {
        audioUnlockButton.addEventListener('click', unlockSpeech);
        setAudioUnlockStatus(
            speechUnlocked
                ? 'เปิดเสียงแล้ว หากไม่ได้ยินให้กดทดสอบอีกครั้ง'
                : 'รอการเปิดเสียงบน browser',
            speechUnlocked ? 'text-success' : 'text-secondary',
        );
    }

    if (voiceReplayButton) {
        voiceReplayButton.addEventListener('click', () => {
            if (!pendingVoiceBroadcast) {
                unlockSpeech();
                return;
            }

            setSpeechUnlocked(true);
            lastVoiceBroadcastId = null;
            maybePlayVoiceBroadcast(pendingVoiceBroadcast, true);
        });
    }

    const pollViewer = async () => {
        try {
            const response = await fetch(feedUrl, {
                headers: {
                    Accept: 'application/json',
                    ...(viewerToken ? { Authorization: `Bearer ${viewerToken}` } : {}),
                },
            });

            if (response.status === 401) {
                setConnection('ไม่ได้เข้าสู่ระบบ', 'text-bg-danger');
                return;
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();
            setConnection('เชื่อมต่อแล้ว', 'text-bg-success');
            renderViewer(payload);

            setTimeout(pollViewer, (payload.polling_interval_seconds ?? 3) * 1000);
        } catch (error) {
            setConnection('การเชื่อมต่อขัดข้อง', 'text-bg-danger');
            setTimeout(pollViewer, 3000);
        }
    };

    pollViewer();
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-font-step]');

    if (!button) {
        return;
    }

    const input = document.getElementById(button.dataset.target);

    if (!input) {
        return;
    }

    const step = Number(button.dataset.fontStep) || 0;
    const min = Number(input.min) || 24;
    const max = Number(input.max) || 120;
    const current = Number(input.value) || min;

    input.value = Math.min(max, Math.max(min, current + step));
});
