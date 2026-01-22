import { useState, useEffect } from 'react'
import { useParams } from 'react-router-dom'

interface TelegramStatus {
  configured: boolean
  enabled: boolean
  chatId: string | null
  lastSentAt: string | null
  sentCount: number
  failedCount: number
}

interface TelegramIntegration {
  botToken: string
  chatId: string
  enabled: boolean
}

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:8080'

export default function TelegramIntegrationPage() {
  const { shopId } = useParams<{ shopId: string }>()
  const [botToken, setBotToken] = useState('')
  const [chatId, setChatId] = useState('')
  const [enabled, setEnabled] = useState(true)
  const [status, setStatus] = useState<TelegramStatus | null>(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [message, setMessage] = useState<{ type: 'success' | 'error'; text: string } | null>(null)

  useEffect(() => {
    fetchStatus()
  }, [shopId])

  const fetchStatus = async () => {
    try {
      const response = await fetch(`${API_URL}/shops/${shopId}/telegram/status`)
      const data: TelegramStatus = await response.json()
      setStatus(data)
      if (data.configured) {
        setEnabled(data.enabled)
      }
    } catch (error) {
      console.error('Failed to fetch status:', error)
    } finally {
      setLoading(false)
    }
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setSaving(true)
    setMessage(null)

    try {
      const response = await fetch(`${API_URL}/shops/${shopId}/telegram/connect`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          botToken,
          chatId,
          enabled,
        } as TelegramIntegration),
      })

      const data = await response.json()

      if (response.ok) {
        setMessage({ type: 'success', text: 'Интеграция успешно сохранена!' })
        setBotToken('')
        setChatId('')
        await fetchStatus()
      } else {
        setMessage({ type: 'error', text: data.error || 'Ошибка сохранения' })
      }
    } catch (error) {
      setMessage({ type: 'error', text: 'Ошибка подключения к серверу' })
    } finally {
      setSaving(false)
    }
  }

  if (loading) {
    return <div className="loading">Загрузка...</div>
  }

  return (
    <div className="container">
      <h1 className="page-title">Telegram Интеграция</h1>

      <div className="card">
        <h2 className="card-title">Настройка бота</h2>

        {message && (
          <div className={`alert alert-${message.type}`}>
            {message.text}
          </div>
        )}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label htmlFor="botToken">Bot Token</label>
            <input
              type="text"
              id="botToken"
              value={botToken}
              onChange={(e) => setBotToken(e.target.value)}
              placeholder="123456:ABC-DEF1234ghIkl-zyx57W2v1u123ew11"
              required
            />
          </div>

          <div className="form-group">
            <label htmlFor="chatId">Chat ID</label>
            <input
              type="text"
              id="chatId"
              value={chatId}
              onChange={(e) => setChatId(e.target.value)}
              placeholder="987654321"
              required
            />
          </div>

          <div className="toggle-group">
            <label className="toggle">
              <input
                type="checkbox"
                checked={enabled}
                onChange={(e) => setEnabled(e.target.checked)}
              />
              <span className="toggle-slider"></span>
            </label>
            <span>Включить уведомления</span>
          </div>

          <button type="submit" className="btn btn-primary" disabled={saving}>
            {saving ? 'Сохранение...' : 'Сохранить'}
          </button>
        </form>

        {status && status.configured && (
          <div className="status-section">
            <h3 className="card-title">Статус интеграции</h3>
            <div className="status-grid">
              <div className="status-item">
                <div className="label">Статус</div>
                <div className={`value ${status.enabled ? 'success' : ''}`}>
                  {status.enabled ? 'Активна' : 'Отключена'}
                </div>
              </div>
              <div className="status-item">
                <div className="label">Chat ID</div>
                <div className="value">{status.chatId || '—'}</div>
              </div>
              <div className="status-item">
                <div className="label">Последняя отправка</div>
                <div className="value">
                  {status.lastSentAt
                    ? new Date(status.lastSentAt).toLocaleString('ru-RU')
                    : '—'}
                </div>
              </div>
              <div className="status-item">
                <div className="label">Отправлено (7 дней)</div>
                <div className="value success">{status.sentCount}</div>
              </div>
              <div className="status-item">
                <div className="label">Ошибок (7 дней)</div>
                <div className={`value ${status.failedCount > 0 ? 'error' : ''}`}>
                  {status.failedCount}
                </div>
              </div>
            </div>
          </div>
        )}

        <div className="hint">
          <div className="hint-title">Как узнать Chat ID?</div>
          <div className="hint-text">
            <ol>
              <li>Создайте бота через @BotFather в Telegram</li>
              <li>Скопируйте полученный токен бота</li>
              <li>Напишите любое сообщение вашему боту</li>
              <li>Откройте в браузере: <code>https://api.telegram.org/bot&lt;TOKEN&gt;/getUpdates</code></li>
              <li>Найдите значение <code>"chat":&#123;"id":...</code> — это ваш Chat ID</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  )
}
