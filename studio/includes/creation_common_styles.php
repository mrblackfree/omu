<style>
        * {
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #09090b;
            color: #fafafa;
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #27272a;
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #3f3f46;
        }

        /* Glass Effect */
        .glass {
            background: rgba(24, 24, 27, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(63, 63, 70, 0.5);
        }

        /* Glow Effects */
        .glow-purple {
            box-shadow: 0 0 20px rgba(168, 85, 247, 0.15);
        }

        .glow-text {
            text-shadow: 0 0 20px rgba(168, 85, 247, 0.5);
        }

        /* Tab Styles */
        .tab-btn {
            position: relative;
            transition: all 0.2s;
        }

        .tab-btn.active {
            color: #a855f7;
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #a855f7, #ec4899);
            border-radius: 2px;
        }

        /* Category Pill */
        .cat-pill {
            transition: all 0.15s;
        }

        .cat-pill:hover {
            background: rgba(168, 85, 247, 0.15);
            border-color: rgba(168, 85, 247, 0.5);
        }

        .cat-pill.active {
            background: linear-gradient(135deg, rgba(168, 85, 247, 0.2), rgba(236, 72, 153, 0.15));
            border-color: #a855f7;
            color: #e9d5ff;
        }

        /* Option Card */
        .opt-card {
            transition: all 0.15s;
            cursor: pointer;
        }

        .opt-card:hover {
            border-color: rgba(168, 85, 247, 0.4);
            transform: translateY(-1px);
        }

        .opt-card.active {
            border-color: #a855f7;
            background: rgba(168, 85, 247, 0.1);
        }

        .opt-card.active .opt-check {
            opacity: 1;
        }

        .opt-check {
            opacity: 0;
            transition: opacity 0.15s;
        }

        /* Textarea */
        .prompt-input {
            background: transparent;
            resize: none;
        }

        .prompt-input::placeholder {
            color: #52525b;
        }

        .prompt-input:focus {
            outline: none;
        }

        /* Generate Button Animation */
        @keyframes pulse-glow {

            0%,
            100% {
                box-shadow: 0 0 20px rgba(168, 85, 247, 0.3);
            }

            50% {
                box-shadow: 0 0 40px rgba(168, 85, 247, 0.5);
            }
        }

        .btn-generate:hover {
            animation: pulse-glow 2s infinite;
        }

        /* Result Card Animation */
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-slide-up {
            animation: slideUp 0.3s ease-out;
        }

        /* Audio Player Styling */
        audio::-webkit-media-controls-panel {
            background: #18181b;
        }

        /* Select Option Color Fix */
        select option {
            background: #18181b;
            color: #fafafa;
        }

        .voice-image-btn {
            position: relative;
            overflow: hidden;
            min-height: 156px;
            border: 2px solid rgba(63, 63, 70, 0.7);
            border-radius: 1rem;
            background-image: linear-gradient(180deg, rgba(12, 12, 14, 0.05), rgba(9, 9, 11, 0.88)), var(--voice-image);
            background-size: cover;
            background-position: center;
            transition: all 0.2s ease;
        }

        .voice-image-btn.voice-female {
            --voice-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAwIiBoZWlnaHQ9IjUwMCIgdmlld0JveD0iMCAwIDgwMCA1MDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CiAgPGRlZnM+CiAgICA8bGluZWFyR3JhZGllbnQgaWQ9ImJnIiB4MT0iMCIgeTE9IjAiIHgyPSIxIiB5Mj0iMSI+CiAgICAgIDxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiM1YjIxYjYiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSI0OCUiIHN0b3AtY29sb3I9IiNkYjI3NzciLz4KICAgICAgPHN0b3Agb2Zmc2V0PSIxMDAlIiBzdG9wLWNvbG9yPSIjMGIxMTIwIi8+CiAgICA8L2xpbmVhckdyYWRpZW50PgogICAgPHJhZGlhbEdyYWRpZW50IGlkPSJsaWdodEEiIGN4PSIwLjIiIGN5PSIwLjE0IiByPSIwLjcyIj4KICAgICAgPHN0b3Agb2Zmc2V0PSIwJSIgc3RvcC1jb2xvcj0iI2ZiY2ZlOCIgc3RvcC1vcGFjaXR5PSIwLjkiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSIxMDAlIiBzdG9wLWNvbG9yPSIjZmJjZmU4IiBzdG9wLW9wYWNpdHk9IjAiLz4KICAgIDwvcmFkaWFsR3JhZGllbnQ+CiAgICA8cmFkaWFsR3JhZGllbnQgaWQ9ImxpZ2h0QiIgY3g9IjAuODIiIGN5PSIwLjM1IiByPSIwLjYyIj4KICAgICAgPHN0b3Agb2Zmc2V0PSIwJSIgc3RvcC1jb2xvcj0iI2M0YjVmZCIgc3RvcC1vcGFjaXR5PSIwLjciLz4KICAgICAgPHN0b3Agb2Zmc2V0PSIxMDAlIiBzdG9wLWNvbG9yPSIjYzRiNWZkIiBzdG9wLW9wYWNpdHk9IjAiLz4KICAgIDwvcmFkaWFsR3JhZGllbnQ+CiAgICA8ZmlsdGVyIGlkPSJibHVyMTIiIHg9Ii0yMCUiIHk9Ii0yMCUiIHdpZHRoPSIxNDAlIiBoZWlnaHQ9IjE0MCUiPgogICAgICA8ZmVHYXVzc2lhbkJsdXIgc3RkRGV2aWF0aW9uPSIxMiIvPgogICAgPC9maWx0ZXI+CiAgPC9kZWZzPgoKICA8cmVjdCB3aWR0aD0iODAwIiBoZWlnaHQ9IjUwMCIgZmlsbD0idXJsKCNiZykiLz4KICA8cmVjdCB3aWR0aD0iODAwIiBoZWlnaHQ9IjUwMCIgZmlsbD0idXJsKCNsaWdodEEpIi8+CiAgPHJlY3Qgd2lkdGg9IjgwMCIgaGVpZ2h0PSI1MDAiIGZpbGw9InVybCgjbGlnaHRCKSIvPgoKICA8ZyBvcGFjaXR5PSIwLjI2Ij4KICAgIDxwYXRoIGQ9Ik0tNDAgMzYwQzgwIDMwMCAyMDAgMzIwIDMyMCAzNjBDNDMwIDM5NiA1NDAgNDEwIDY2MCAzNTZDNzQwIDMyMiA3OTAgMzIwIDg2MCAzNDhWNTAwSC00MFYzNjBaIiBmaWxsPSIjZjVkMGZlIi8+CiAgICA8cGF0aCBkPSJNLTQwIDQwNkM5MCAzNDAgMjMwIDM1MCAzNTAgMzk1QzQ3MCA0NDAgNTkwIDQ1NSA3MTAgNDA1Qzc2MCAzODQgODEwIDM4NCA4NjAgNDAwVjUwMEgtNDBWNDA2WiIgZmlsbD0iIzY3ZThmOSIgZmlsbC1vcGFjaXR5PSIwLjM1Ii8+CiAgPC9nPgoKICA8ZyBvcGFjaXR5PSIwLjciIGZpbHRlcj0idXJsKCNibHVyMTIpIj4KICAgIDxjaXJjbGUgY3g9IjEzOCIgY3k9IjEwNiIgcj0iNTIiIGZpbGw9IiNmOWE4ZDQiLz4KICAgIDxjaXJjbGUgY3g9IjY5MCIgY3k9IjEyMiIgcj0iNDgiIGZpbGw9IiNhNzhiZmEiLz4KICA8L2c+CgogIDxnIGZpbGw9Im5vbmUiIHN0cm9rZT0iI2ZkZjRmZiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2Utd2lkdGg9IjQiIG9wYWNpdHk9IjAuNTUiPgogICAgPHBhdGggZD0iTTc0IDIzNEMxMjYgMjA2IDE3MiAyMDYgMjI0IDIzNCIvPgogICAgPHBhdGggZD0iTTc2IDI1NkMxMzIgMjI4IDE4MCAyMjggMjM2IDI1NiIvPgogICAgPHBhdGggZD0iTTU3NiAyMjJDNjI4IDE5NCA2NzQgMTk0IDcyNiAyMjIiLz4KICA8L2c+CgogIDxnIHRyYW5zZm9ybT0idHJhbnNsYXRlKDMxMiAxMTgpIj4KICAgIDxlbGxpcHNlIGN4PSI4OCIgY3k9IjMxNiIgcng9IjE0NSIgcnk9IjU4IiBmaWxsPSIjMGYxNzJhIiBmaWxsLW9wYWNpdHk9IjAuNDUiLz4KICAgIDxwYXRoIGQ9Ik0xOCAyODRDMTggMjEwIDQyIDE1OCA4NiAxNThDMTMwIDE1OCAxNTggMjEwIDE1OCAyODRWMzE2SDE4VjI4NFoiIGZpbGw9IiNmYmNmZTgiIGZpbGwtb3BhY2l0eT0iMC45Ii8+CiAgICA8Y2lyY2xlIGN4PSI4OCIgY3k9IjEyNCIgcj0iNjIiIGZpbGw9IiNmZGU3ZjMiLz4KICAgIDxwYXRoIGQ9Ik0yOCAxMjRDMjggNzggNTYgNDQgODggNDRDMTIwIDQ0IDE0OCA3OCAxNDggMTI0QzE0MiAxMDggMTI4IDk4IDExMiA5OEg2NEM0OCA5OCAzNCAxMDggMjggMTI0WiIgZmlsbD0iIzJlMTA2NSIvPgogICAgPHBhdGggZD0iTTQ0IDE4OEM1OCAyMDYgNzIgMjE0IDg4IDIxNEMxMDQgMjE0IDEyMCAyMDYgMTMyIDE4OFYyODRINDRWMTg4WiIgZmlsbD0iI2ZkZjJmOCIvPgogICAgPHJlY3QgeD0iMTcwIiB5PSIxODAiIHdpZHRoPSIyOCIgaGVpZ2h0PSI5OCIgcng9IjE0IiBmaWxsPSIjZmNlN2YzIi8+CiAgICA8cmVjdCB4PSIxNzgiIHk9IjE1NiIgd2lkdGg9IjEyIiBoZWlnaHQ9IjM4IiByeD0iNiIgZmlsbD0iI2ZiY2ZlOCIvPgogICAgPGNpcmNsZSBjeD0iMTg0IiBjeT0iMTUyIiByPSIyMCIgZmlsbD0iI2Y5YThkNCIvPgogIDwvZz4KPC9zdmc+Cg==');
        }

        .voice-image-btn.voice-male {
            --voice-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAwIiBoZWlnaHQ9IjUwMCIgdmlld0JveD0iMCAwIDgwMCA1MDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CiAgPGRlZnM+CiAgICA8bGluZWFyR3JhZGllbnQgaWQ9ImJnIiB4MT0iMCIgeTE9IjAiIHgyPSIxIiB5Mj0iMSI+CiAgICAgIDxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiMwZTc0OTAiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSI0NSUiIHN0b3AtY29sb3I9IiMyNTYzZWIiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSIxMDAlIiBzdG9wLWNvbG9yPSIjMGExMDIwIi8+CiAgICA8L2xpbmVhckdyYWRpZW50PgogICAgPHJhZGlhbEdyYWRpZW50IGlkPSJsaWdodEEiIGN4PSIwLjIiIGN5PSIwLjE4IiByPSIwLjc0Ij4KICAgICAgPHN0b3Agb2Zmc2V0PSIwJSIgc3RvcC1jb2xvcj0iIzdkZDNmYyIgc3RvcC1vcGFjaXR5PSIwLjkiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSIxMDAlIiBzdG9wLWNvbG9yPSIjN2RkM2ZjIiBzdG9wLW9wYWNpdHk9IjAiLz4KICAgIDwvcmFkaWFsR3JhZGllbnQ+CiAgICA8cmFkaWFsR3JhZGllbnQgaWQ9ImxpZ2h0QiIgY3g9IjAuODIiIGN5PSIwLjI4IiByPSIwLjYyIj4KICAgICAgPHN0b3Agb2Zmc2V0PSIwJSIgc3RvcC1jb2xvcj0iIzkzYzVmZCIgc3RvcC1vcGFjaXR5PSIwLjY1Ii8+CiAgICAgIDxzdG9wIG9mZnNldD0iMTAwJSIgc3RvcC1jb2xvcj0iIzkzYzVmZCIgc3RvcC1vcGFjaXR5PSIwIi8+CiAgICA8L3JhZGlhbEdyYWRpZW50PgogICAgPGZpbHRlciBpZD0iYmx1cjEyIiB4PSItMjAlIiB5PSItMjAlIiB3aWR0aD0iMTQwJSIgaGVpZ2h0PSIxNDAlIj4KICAgICAgPGZlR2F1c3NpYW5CbHVyIHN0ZERldmlhdGlvbj0iMTIiLz4KICAgIDwvZmlsdGVyPgogIDwvZGVmcz4KCiAgPHJlY3Qgd2lkdGg9IjgwMCIgaGVpZ2h0PSI1MDAiIGZpbGw9InVybCgjYmcpIi8+CiAgPHJlY3Qgd2lkdGg9IjgwMCIgaGVpZ2h0PSI1MDAiIGZpbGw9InVybCgjbGlnaHRBKSIvPgogIDxyZWN0IHdpZHRoPSI4MDAiIGhlaWdodD0iNTAwIiBmaWxsPSJ1cmwoI2xpZ2h0QikiLz4KCiAgPGcgb3BhY2l0eT0iMC4yNCI+CiAgICA8cGF0aCBkPSJNLTMwIDM2OEMxMDAgMzE0IDIyNiAzMjYgMzUwIDM3MkM0NjYgNDE2IDU5MCA0MjQgNzA2IDM3MkM3NjggMzQ1IDgxOCAzNDQgODYwIDM2MlY1MDBILTMwVjM2OFoiIGZpbGw9IiNkYmVhZmUiLz4KICAgIDxwYXRoIGQ9Ik0tMzAgNDE0Qzk2IDM1NiAyMjggMzYwIDM1NCA0MDVDNDcwIDQ0OCA2MDQgNDU2IDcyMiA0MTRDNzcwIDM5NiA4MTggMzk0IDg2MCA0MDhWNTAwSC0zMFY0MTRaIiBmaWxsPSIjNmVlN2Y5IiBmaWxsLW9wYWNpdHk9IjAuMyIvPgogIDwvZz4KCiAgPGcgb3BhY2l0eT0iMC42NSIgZmlsdGVyPSJ1cmwoI2JsdXIxMikiPgogICAgPGNpcmNsZSBjeD0iMTMyIiBjeT0iMTA4IiByPSI1MiIgZmlsbD0iIzY3ZThmOSIvPgogICAgPGNpcmNsZSBjeD0iNjkyIiBjeT0iMTI0IiByPSI0OCIgZmlsbD0iIzYwYTVmYSIvPgogIDwvZz4KCiAgPGcgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjZGJlYWZlIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS13aWR0aD0iNCIgb3BhY2l0eT0iMC41Ij4KICAgIDxwYXRoIGQ9Ik03MiAyMzZDMTI0IDIwOCAxNzAgMjA4IDIyMiAyMzYiLz4KICAgIDxwYXRoIGQ9Ik03MiAyNThDMTI4IDIzMCAxNzYgMjMwIDIzMiAyNTgiLz4KICAgIDxwYXRoIGQ9Ik01NzggMjI4QzYzMCAyMDAgNjc2IDIwMCA3MjggMjI4Ii8+CiAgPC9nPgoKICA8ZyB0cmFuc2Zvcm09InRyYW5zbGF0ZSgzMDIgMTEyKSI+CiAgICA8ZWxsaXBzZSBjeD0iOTgiIGN5PSIzMjIiIHJ4PSIxNTAiIHJ5PSI2MCIgZmlsbD0iIzBiMTIyNCIgZmlsbC1vcGFjaXR5PSIwLjQ1Ii8+CiAgICA8cGF0aCBkPSJNMjYgMjg2QzI2IDIxNiA1NiAxNzAgMTAwIDE3MEMxNDQgMTcwIDE3MiAyMTYgMTcyIDI4NlYzMjJIMjZWMjg2WiIgZmlsbD0iI2JmZGJmZSIgZmlsbC1vcGFjaXR5PSIwLjkiLz4KICAgIDxjaXJjbGUgY3g9IjEwMCIgY3k9IjEyMiIgcj0iNjIiIGZpbGw9IiNkYmVhZmUiLz4KICAgIDxwYXRoIGQ9Ik0zOCAxMjRDMzggODIgNjQgNTAgMTAwIDUwQzEzNiA1MCAxNjIgODIgMTYyIDEyNEMxNTIgMTEyIDEzNiAxMDQgMTIwIDEwNEg4MEM2NCAxMDQgNDggMTEyIDM4IDEyNFoiIGZpbGw9IiMxZTNhOGEiLz4KICAgIDxwYXRoIGQ9Ik01NCAxOTRDNjggMjEwIDgyIDIxOCAxMDAgMjE4QzExOCAyMTggMTMyIDIxMCAxNDYgMTk0VjI4Nkg1NFYxOTRaIiBmaWxsPSIjZWZmNmZmIi8+CiAgICA8cmVjdCB4PSIxNzgiIHk9IjE4MCIgd2lkdGg9IjMwIiBoZWlnaHQ9IjEwNiIgcng9IjE1IiBmaWxsPSIjZTBmMmZlIi8+CiAgICA8cmVjdCB4PSIxODgiIHk9IjE1NCIgd2lkdGg9IjEwIiBoZWlnaHQ9IjM2IiByeD0iNSIgZmlsbD0iI2JhZTZmZCIvPgogICAgPGNpcmNsZSBjeD0iMTkzIiBjeT0iMTUwIiByPSIyMCIgZmlsbD0iIzY3ZThmOSIvPgogIDwvZz4KPC9zdmc+Cg==');
        }

        .voice-image-btn.voice-child {
            --voice-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAwIiBoZWlnaHQ9IjUwMCIgdmlld0JveD0iMCAwIDgwMCA1MDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CiAgPGRlZnM+CiAgICA8bGluZWFyR3JhZGllbnQgaWQ9ImJnIiB4MT0iMCIgeTE9IjAiIHgyPSIxIiB5Mj0iMSI+CiAgICAgIDxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiMxNmEzNGEiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSI0NSUiIHN0b3AtY29sb3I9IiMxNGI4YTYiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSIxMDAlIiBzdG9wLWNvbG9yPSIjMGMxMzIyIi8+CiAgICA8L2xpbmVhckdyYWRpZW50PgogICAgPHJhZGlhbEdyYWRpZW50IGlkPSJsaWdodEEiIGN4PSIwLjE4IiBjeT0iMC4xNiIgcj0iMC43NCI+CiAgICAgIDxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiNiYmY3ZDAiIHN0b3Atb3BhY2l0eT0iMC45MiIvPgogICAgICA8c3RvcCBvZmZzZXQ9IjEwMCUiIHN0b3AtY29sb3I9IiNiYmY3ZDAiIHN0b3Atb3BhY2l0eT0iMCIvPgogICAgPC9yYWRpYWxHcmFkaWVudD4KICAgIDxyYWRpYWxHcmFkaWVudCBpZD0ibGlnaHRCIiBjeD0iMC44NCIgY3k9IjAuMjgiIHI9IjAuNjQiPgogICAgICA8c3RvcCBvZmZzZXQ9IjAlIiBzdG9wLWNvbG9yPSIjZmRlNjhhIiBzdG9wLW9wYWNpdHk9IjAuNzIiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSIxMDAlIiBzdG9wLWNvbG9yPSIjZmRlNjhhIiBzdG9wLW9wYWNpdHk9IjAiLz4KICAgIDwvcmFkaWFsR3JhZGllbnQ+CiAgICA8ZmlsdGVyIGlkPSJibHVyMTAiIHg9Ii0yMCUiIHk9Ii0yMCUiIHdpZHRoPSIxNDAlIiBoZWlnaHQ9IjE0MCUiPgogICAgICA8ZmVHYXVzc2lhbkJsdXIgc3RkRGV2aWF0aW9uPSIxMCIvPgogICAgPC9maWx0ZXI+CiAgPC9kZWZzPgoKICA8cmVjdCB3aWR0aD0iODAwIiBoZWlnaHQ9IjUwMCIgZmlsbD0idXJsKCNiZykiLz4KICA8cmVjdCB3aWR0aD0iODAwIiBoZWlnaHQ9IjUwMCIgZmlsbD0idXJsKCNsaWdodEEpIi8+CiAgPHJlY3Qgd2lkdGg9IjgwMCIgaGVpZ2h0PSI1MDAiIGZpbGw9InVybCgjbGlnaHRCKSIvPgoKICA8ZyBvcGFjaXR5PSIwLjI0Ij4KICAgIDxwYXRoIGQ9Ik0tMjYgMzcyQzkwIDMyNCAyMDggMzM2IDMyOCAzNzRDNDUyIDQxNCA1NzQgNDI4IDcwMCAzNzRDNzYwIDM0OCA4MTIgMzQ2IDg1NiAzNjRWNTAwSC0yNlYzNzJaIiBmaWxsPSIjZWNmY2NiIi8+CiAgICA8cGF0aCBkPSJNLTI2IDQxOEM5OCAzNjIgMjMwIDM2OCAzNTYgNDEwQzQ3NCA0NDkgNjA2IDQ1OCA3MjQgNDE4Qzc3MiA0MDAgODE4IDM5OCA4NTYgNDEwVjUwMEgtMjZWNDE4WiIgZmlsbD0iI2E3ZjNkMCIgZmlsbC1vcGFjaXR5PSIwLjM0Ii8+CiAgPC9nPgoKICA8ZyBvcGFjaXR5PSIwLjciIGZpbHRlcj0idXJsKCNibHVyMTApIj4KICAgIDxjaXJjbGUgY3g9IjExOCIgY3k9IjEwNCIgcj0iNDgiIGZpbGw9IiM4NmVmYWMiLz4KICAgIDxjaXJjbGUgY3g9IjY5MiIgY3k9IjExOCIgcj0iNDQiIGZpbGw9IiNmZGU2OGEiLz4KICA8L2c+CgogIDxnIGZpbGw9IiNmZWY5YzMiIG9wYWNpdHk9IjAuNyI+CiAgICA8Y2lyY2xlIGN4PSI1OTYiIGN5PSI5NiIgcj0iNSIvPgogICAgPGNpcmNsZSBjeD0iNjI2IiBjeT0iNzgiIHI9IjQiLz4KICAgIDxjaXJjbGUgY3g9IjY1NCIgY3k9IjEwMiIgcj0iNSIvPgogICAgPGNpcmNsZSBjeD0iNjc4IiBjeT0iODIiIHI9IjQiLz4KICA8L2c+CgogIDxnIHRyYW5zZm9ybT0idHJhbnNsYXRlKDMxNiAxMjIpIj4KICAgIDxlbGxpcHNlIGN4PSI4OCIgY3k9IjMxMiIgcng9IjE0NiIgcnk9IjU4IiBmaWxsPSIjMGExMDIwIiBmaWxsLW9wYWNpdHk9IjAuNDUiLz4KICAgIDxwYXRoIGQ9Ik0zMCAyODZDMzAgMjE4IDU0IDE3NCA4OCAxNzRDMTIyIDE3NCAxNDYgMjE4IDE0NiAyODZWMzEySDMwVjI4NloiIGZpbGw9IiNkY2ZjZTciIGZpbGwtb3BhY2l0eT0iMC45MiIvPgogICAgPGNpcmNsZSBjeD0iODgiIGN5PSIxMjYiIHI9IjU4IiBmaWxsPSIjZjBmZGY0Ii8+CiAgICA8cGF0aCBkPSJNMzYgMTI0QzM2IDkwIDU4IDY0IDg4IDY0QzExOCA2NCAxNDAgOTAgMTQwIDEyNEMxMzIgMTE0IDEyMCAxMDggMTA2IDEwOEg3MEM1NiAxMDggNDQgMTE0IDM2IDEyNFoiIGZpbGw9IiMxNDUzMmQiLz4KICAgIDxwYXRoIGQ9Ik01MiAxOTRDNjQgMjA4IDc2IDIxNiA4OCAyMTZDMTAwIDIxNiAxMTIgMjA4IDEyNCAxOTRWMjg2SDUyVjE5NFoiIGZpbGw9IiNmN2ZlZTciLz4KICAgIDxyZWN0IHg9IjE2MiIgeT0iMTkwIiB3aWR0aD0iMjQiIGhlaWdodD0iOTQiIHJ4PSIxMiIgZmlsbD0iI2Q5Zjk5ZCIvPgogICAgPGNpcmNsZSBjeD0iMTc0IiBjeT0iMTgwIiByPSIxNiIgZmlsbD0iI2ZlZjA4YSIvPgogIDwvZz4KPC9zdmc+Cg==');
        }

        .voice-image-btn.voice-duet {
            --voice-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAwIiBoZWlnaHQ9IjUwMCIgdmlld0JveD0iMCAwIDgwMCA1MDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CiAgPGRlZnM+CiAgICA8bGluZWFyR3JhZGllbnQgaWQ9ImJnIiB4MT0iMCIgeTE9IjAiIHgyPSIxIiB5Mj0iMSI+CiAgICAgIDxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiM3YzNhZWQiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSI0MiUiIHN0b3AtY29sb3I9IiNlYzQ4OTkiLz4KICAgICAgPHN0b3Agb2Zmc2V0PSIxMDAlIiBzdG9wLWNvbG9yPSIjMWQ0ZWQ4Ii8+CiAgICA8L2xpbmVhckdyYWRpZW50PgogICAgPHJhZGlhbEdyYWRpZW50IGlkPSJsaWdodEEiIGN4PSIwLjE4IiBjeT0iMC4xNiIgcj0iMC43MiI+CiAgICAgIDxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiNmNWQwZmUiIHN0b3Atb3BhY2l0eT0iMC45Ii8+CiAgICAgIDxzdG9wIG9mZnNldD0iMTAwJSIgc3RvcC1jb2xvcj0iI2Y1ZDBmZSIgc3RvcC1vcGFjaXR5PSIwIi8+CiAgICA8L3JhZGlhbEdyYWRpZW50PgogICAgPHJhZGlhbEdyYWRpZW50IGlkPSJsaWdodEIiIGN4PSIwLjg0IiBjeT0iMC4yIiByPSIwLjY0Ij4KICAgICAgPHN0b3Agb2Zmc2V0PSIwJSIgc3RvcC1jb2xvcj0iI2JmZGJmZSIgc3RvcC1vcGFjaXR5PSIwLjY4Ii8+CiAgICAgIDxzdG9wIG9mZnNldD0iMTAwJSIgc3RvcC1jb2xvcj0iI2JmZGJmZSIgc3RvcC1vcGFjaXR5PSIwIi8+CiAgICA8L3JhZGlhbEdyYWRpZW50PgogICAgPGZpbHRlciBpZD0iYmx1cjEyIiB4PSItMjAlIiB5PSItMjAlIiB3aWR0aD0iMTQwJSIgaGVpZ2h0PSIxNDAlIj4KICAgICAgPGZlR2F1c3NpYW5CbHVyIHN0ZERldmlhdGlvbj0iMTIiLz4KICAgIDwvZmlsdGVyPgogIDwvZGVmcz4KCiAgPHJlY3Qgd2lkdGg9IjgwMCIgaGVpZ2h0PSI1MDAiIGZpbGw9InVybCgjYmcpIi8+CiAgPHJlY3Qgd2lkdGg9IjgwMCIgaGVpZ2h0PSI1MDAiIGZpbGw9InVybCgjbGlnaHRBKSIvPgogIDxyZWN0IHdpZHRoPSI4MDAiIGhlaWdodD0iNTAwIiBmaWxsPSJ1cmwoI2xpZ2h0QikiLz4KCiAgPGcgb3BhY2l0eT0iMC4yMyI+CiAgICA8cGF0aCBkPSJNLTMwIDM3MkM5NiAzMjIgMjIyIDMzNCAzNDYgMzc2QzQ2OCA0MTYgNTkwIDQyNiA3MTAgMzc2Qzc2OCAzNTAgODE2IDM1MCA4NjAgMzY0VjUwMEgtMzBWMzcyWiIgZmlsbD0iI2ZjZTdmMyIvPgogICAgPHBhdGggZD0iTS0zMCA0MjBDMTAyIDM2MiAyMzYgMzY4IDM2MiA0MTJDNDc4IDQ1MCA2MTAgNDYwIDczMCA0MjBDNzc2IDQwNCA4MTggNDAyIDg2MCA0MTJWNTAwSC0zMFY0MjBaIiBmaWxsPSIjYmZkYmZlIiBmaWxsLW9wYWNpdHk9IjAuMyIvPgogIDwvZz4KCiAgPGcgb3BhY2l0eT0iMC42NSIgZmlsdGVyPSJ1cmwoI2JsdXIxMikiPgogICAgPGNpcmNsZSBjeD0iMTIwIiBjeT0iMTEwIiByPSI1MCIgZmlsbD0iI2Y5YThkNCIvPgogICAgPGNpcmNsZSBjeD0iNjkyIiBjeT0iMTE2IiByPSI0NiIgZmlsbD0iIzkzYzVmZCIvPgogIDwvZz4KCiAgPGcgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjZmRmNGZmIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS13aWR0aD0iNCIgb3BhY2l0eT0iMC40OCI+CiAgICA8cGF0aCBkPSJNNjQgMjQ0QzExNiAyMTQgMTY0IDIxNCAyMTYgMjQ0Ii8+CiAgICA8cGF0aCBkPSJNNTg0IDIzNkM2MzYgMjA2IDY4NCAyMDYgNzM2IDIzNiIvPgogICAgPHBhdGggZD0iTTMwMCAxNzZDMzM0IDE1NiAzNjQgMTU2IDM5OCAxNzYiLz4KICAgIDxwYXRoIGQ9Ik00MDIgMTc2QzQzNiAxNTYgNDY2IDE1NiA1MDAgMTc2Ii8+CiAgPC9nPgoKICA8ZyB0cmFuc2Zvcm09InRyYW5zbGF0ZSgyMjAgMTEwKSI+CiAgICA8ZWxsaXBzZSBjeD0iMTg4IiBjeT0iMzMwIiByeD0iMTkwIiByeT0iNjAiIGZpbGw9IiMwYjEwMjIiIGZpbGwtb3BhY2l0eT0iMC40NSIvPgoKICAgIDxwYXRoIGQ9Ik03MCAyOTRDNzAgMjE4IDkyIDE3MiAxMjYgMTcyQzE2MCAxNzIgMTg0IDIxOCAxODQgMjk0VjMyNkg3MFYyOTRaIiBmaWxsPSIjZmNlN2YzIiBmaWxsLW9wYWNpdHk9IjAuOTIiLz4KICAgIDxjaXJjbGUgY3g9IjEyNiIgY3k9IjEyNiIgcj0iNTYiIGZpbGw9IiNmZGYyZjgiLz4KICAgIDxwYXRoIGQ9Ik03NCAxMjRDNzQgOTAgOTYgNjQgMTI2IDY0QzE1NiA2NCAxNzggOTAgMTc4IDEyNEMxNzAgMTE0IDE1OCAxMDggMTQ0IDEwOEgxMDhDOTQgMTA4IDgyIDExNCA3NCAxMjRaIiBmaWxsPSIjNTgxYzg3Ii8+CiAgICA8cGF0aCBkPSJNOTIgMTk2QzEwMiAyMTIgMTE0IDIyMCAxMjYgMjIwQzEzOCAyMjAgMTUwIDIxMiAxNjAgMTk2VjI5NEg5MlYxOTZaIiBmaWxsPSIjZmZmMWYyIi8+CgogICAgPHBhdGggZD0iTTE5NCAyOTZDMTk0IDIyMCAyMTYgMTc0IDI1MCAxNzRDMjg0IDE3NCAzMDggMjIwIDMwOCAyOTZWMzI2SDE5NFYyOTZaIiBmaWxsPSIjZGJlYWZlIiBmaWxsLW9wYWNpdHk9IjAuOTIiLz4KICAgIDxjaXJjbGUgY3g9IjI1MCIgY3k9IjEyOCIgcj0iNTYiIGZpbGw9IiNlZmY2ZmYiLz4KICAgIDxwYXRoIGQ9Ik0xOTggMTI2QzE5OCA5MiAyMjAgNjYgMjUwIDY2QzI4MCA2NiAzMDIgOTIgMzAyIDEyNkMyOTQgMTE2IDI4MiAxMTAgMjY4IDExMEgyMzJDMjE4IDExMCAyMDYgMTE2IDE5OCAxMjZaIiBmaWxsPSIjMWUzYThhIi8+CiAgICA8cGF0aCBkPSJNMjE2IDE5OEMyMjYgMjE0IDIzOCAyMjIgMjUwIDIyMkMyNjIgMjIyIDI3NCAyMTQgMjg0IDE5OFYyOTZIMjE2VjE5OFoiIGZpbGw9IiNmOGZhZmMiLz4KICA8L2c+Cjwvc3ZnPgo=');
        }

        .voice-image-btn.voice-child-duet {
            --voice-image: url('/images/voice-child-duet.svg');
        }

        .voice-image-btn.voice-group {
            --voice-image: url('/images/voice-group.svg');
        }

        .voice-image-btn::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(to top, rgba(9, 9, 11, 0.9) 8%, rgba(9, 9, 11, 0.25) 55%, rgba(9, 9, 11, 0.05) 100%);
            transition: opacity 0.2s ease;
        }

        .voice-image-btn:hover {
            transform: translateY(-2px);
            border-color: rgba(168, 85, 247, 0.6);
        }

        .voice-image-btn.active {
            border-color: rgba(168, 85, 247, 1);
            box-shadow: 0 10px 28px rgba(168, 85, 247, 0.25);
        }

        .voice-image-btn.active::before {
            opacity: 0.75;
        }

        .voice-meta {
            position: absolute;
            left: 0.8rem;
            right: 0.8rem;
            bottom: 0.75rem;
            z-index: 2;
        }

        .voice-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 700;
            color: #d4d4d8;
            line-height: 1.2;
            margin-bottom: 0.15rem;
        }

        .voice-sub {
            display: block;
            font-size: 0.72rem;
            color: #a1a1aa;
            line-height: 1.2;
        }

        .lang-btn {
            position: relative;
            min-height: 7.75rem;
            padding: 0;
            overflow: hidden;
        }

        .lang-btn .lang-flag {
            position: absolute;
            inset: 0;
            display: block;
            overflow: hidden;
            background-color: #1f2937;
            transition: transform 0.25s ease;
            transform-origin: center;
        }

        .lang-btn .lang-flag svg {
            width: 100%;
            height: 100%;
            display: block;
        }

        .lang-btn[data-lang="ko"] .lang-flag {
            background-color: #fff;
        }

        .lang-btn[data-lang="en"] .lang-flag {
            background-color: #fff;
        }

        .lang-btn::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(9, 9, 11, 0.08) 0%, rgba(9, 9, 11, 0.2) 52%, rgba(9, 9, 11, 0.62) 100%);
            pointer-events: none;
            transition: background 0.25s ease;
        }

        .lang-btn:hover .lang-flag {
            transform: scale(1.06);
        }

        .lang-btn .lang-meta {
            position: absolute;
            left: 0.7rem;
            right: 0.7rem;
            bottom: 0.65rem;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .lang-btn .lang-label {
            font-size: 0.78rem;
            font-weight: 800;
            color: #fff;
            line-height: 1.1;
            text-shadow: 0 1px 6px rgba(0, 0, 0, 0.45);
        }

        .lang-btn .lang-code {
            font-size: 0.65rem;
            font-weight: 800;
            color: #f4f4f5;
            letter-spacing: 0.04em;
            background: rgba(9, 9, 11, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.28);
            border-radius: 999px;
            padding: 0.1rem 0.45rem;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
        }

        .lang-btn.active {
            border-color: rgba(168, 85, 247, 1) !important;
            box-shadow: 0 10px 28px rgba(168, 85, 247, 0.24);
        }

        .lang-btn.active::after {
            background: linear-gradient(180deg, rgba(76, 29, 149, 0.1) 0%, rgba(76, 29, 149, 0.32) 52%, rgba(76, 29, 149, 0.72) 100%);
        }

        .lang-btn-simple {
            min-height: auto;
            padding: 0.6rem 0.95rem;
            border-radius: 9999px;
            border: 1px solid rgba(63, 63, 70, 0.6);
            background: rgba(24, 24, 27, 0.6);
            color: #a1a1aa;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
            overflow: visible;
        }

        .lang-btn-simple:hover {
            border-color: rgba(168, 85, 247, 0.5);
            color: #e4e4e7;
        }

        .lang-btn-simple.active {
            border-color: rgba(168, 85, 247, 1) !important;
            background: rgba(168, 85, 247, 0.18);
            color: #fff;
            box-shadow: 0 10px 24px rgba(168, 85, 247, 0.18);
        }

        .lang-btn-simple::after,
        .lang-btn-simple.active::after {
            content: none;
        }

        .lux-select {
            width: 100%;
            min-height: 3.25rem;
            border-radius: 0.9rem;
            border: 1px solid rgba(113, 113, 122, 0.65);
            background-color: rgba(17, 24, 39, 0.88);
            color: #f4f4f5;
            font-weight: 600;
            font-size: 0.95rem;
            line-height: 1.25rem;
            padding: 0.8rem 2.8rem 0.8rem 0.95rem;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
            appearance: none;
            -webkit-appearance: none;
            background-image: linear-gradient(transparent, transparent), url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%23d4d4d8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.9rem center;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
        }

        .lux-select:hover {
            border-color: rgba(168, 85, 247, 0.55);
            background-color: rgba(24, 24, 27, 0.9);
        }

        .lux-select:focus {
            border-color: rgba(168, 85, 247, 0.95);
            box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.22);
        }

        .lux-select option {
            color: #111827;
            background: #f5f5f5;
        }

        #mainContent {
            min-width: 0;
        }
    </style>
