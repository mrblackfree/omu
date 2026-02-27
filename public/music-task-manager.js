/**
 * OMU Music Task Manager
 * Handles background polling and notifications across all pages
 */

const MusicTaskManager = {
    STORAGE_KEY: 'omu_pending_tasks',
    POLL_INTERVAL: 4000,
    MAX_TASK_AGE: 1800000,
    callbacks: [],

    init() {
        // Request notification permission on first interaction if supported
        if ("Notification" in window && Notification.permission === "default") {
            document.addEventListener('click', () => {
                Notification.requestPermission();
            }, { once: true });
        }

        // Start checking for existing tasks
        this.run();
    },

    register(taskId, title, prompt, style) {
        const tasks = this.getTasks();
        tasks.push({
            taskId,
            title,
            prompt,
            style,
            startTime: Date.now()
        });
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(tasks));

        console.log(`[MusicTask] Registered task: ${taskId}`);
        if (!this.isPolling) {
            this.run();
        }
    },

    getTasks() {
        const stored = localStorage.getItem(this.STORAGE_KEY);
        return stored ? JSON.parse(stored) : [];
    },

    removeTask(taskId) {
        const tasks = this.getTasks().filter(t => t.taskId !== taskId);
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(tasks));
    },

    replaceTaskId(oldTaskId, newTaskId) {
        if (!oldTaskId || !newTaskId || oldTaskId === newTaskId) return;
        const tasks = this.getTasks();
        const idx = tasks.findIndex(t => t.taskId === oldTaskId);
        if (idx === -1) return;
        tasks[idx].taskId = newTaskId;
        tasks[idx].startTime = Date.now();
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(tasks));
        console.log(`[MusicTask] Task rerouted: ${oldTaskId} -> ${newTaskId}`);
    },

    onComplete(callback) {
        this.callbacks.push(callback);
    },

    async run() {
        const tasks = this.getTasks();
        if (tasks.length === 0) {
            this.isPolling = false;
            return;
        }

        this.isPolling = true;

        for (const task of tasks) {
            await this.checkStatus(task);
        }

        // Continue polling if tasks remain
        if (this.getTasks().length > 0) {
            setTimeout(() => this.run(), this.POLL_INTERVAL);
        } else {
            this.isPolling = false;
        }
    },

    async checkStatus(task) {
        // Timeout check: 30 minutes
        if (Date.now() - task.startTime > this.MAX_TASK_AGE) {
            console.log(`[MusicTask] Task ${task.taskId} timed out.`);
            this.removeTask(task.taskId);
            this.notify('노래 생성 시간이 길어지고 있습니다. 잠시 후 라이브러리에서 다시 확인해주세요.', true);
            // Trigger callbacks with failed status so UI knows to stop
            this.callbacks.forEach(cb => cb({ status: 'failed', error: '시간 초과 (30분)' }));
            return;
        }

        try {
            const url = `/api/check_status.php?taskId=${task.taskId}&prompt=${encodeURIComponent(task.prompt || '')}&style=${encodeURIComponent(task.style || '')}`;
            const res = await fetch(url);

            if (!res.ok) {
                const errorData = await res.json().catch(() => ({}));
                console.error(`[MusicTask] API Error for ${task.taskId}:`, errorData);
                // If it's a permanent error (like 400 with a message), we should stop
                if (res.status === 400) {
                    this.removeTask(task.taskId);
                    this.notify('음악 생성 오류 발생: ' + (errorData.error || '잠시 후 다시 시도해주세요.'), true);
                    this.callbacks.forEach(cb => cb({ status: 'failed', error: errorData.error }));
                }
                return;
            }

            const data = await res.json();

            if (data && data.retryTaskId && data.retryTaskId !== task.taskId) {
                this.replaceTaskId(task.taskId, data.retryTaskId);
                this.notify('내부 오류 감지로 자동 재시도 중입니다...', false);
                return;
            }

            if (data.status === 'complete') {
                console.log(`[MusicTask] Task ${task.taskId} completed!`);
                this.removeTask(task.taskId);
                this.notify(data.title || task.title || '노래 생성 완료');

                // Trigger callbacks for active page UI
                this.callbacks.forEach(cb => cb(data));

                // Refresh persistent notifications if system exists
                if (typeof refreshNotifications === 'function') {
                    refreshNotifications();
                }
            } else if (data.status === 'failed') {
                console.error(`[MusicTask] Task ${task.taskId} failed: ${data.error}`);
                this.removeTask(task.taskId);
                this.notify('노래 생성 실패: ' + (data.error || '잠시 후 다시 시도해주세요.'), true);
                this.callbacks.forEach(cb => cb(data));
            }
        } catch (err) {
            console.error(`[MusicTask] Connection error for ${task.taskId}`, err);
        }
    },

    notify(message, isError = false) {
        // 1. Browser Notification
        if ("Notification" in window && Notification.permission === "granted") {
            new Notification(isError ? "OMU 오류" : "OMU 생성 완료", {
                body: message,
                icon: '/images/omu-logo.png'
            });
        }

        // 2. Simple Toast (If available or just alert)
        console.log(`[MusicTask Notification] ${message}`);

        // Optional: Dispatch custom event for global UI listeners
        window.dispatchEvent(new CustomEvent('omu-music-complete', {
            detail: { message, isError }
        }));
    }
};

// Initialize manager
MusicTaskManager.init();
