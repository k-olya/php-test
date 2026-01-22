import React from 'react'
import ReactDOM from 'react-dom/client'
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import TelegramIntegrationPage from './pages/TelegramIntegrationPage'
import './index.css'

ReactDOM.createRoot(document.getElementById('root')!).render(
  <React.StrictMode>
    <BrowserRouter>
      <Routes>
        <Route path="/shops/:shopId/growth/telegram" element={<TelegramIntegrationPage />} />
        <Route path="/" element={<Navigate to="/shops/1/growth/telegram" replace />} />
      </Routes>
    </BrowserRouter>
  </React.StrictMode>,
)
