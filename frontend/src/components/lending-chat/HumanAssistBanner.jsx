/**
 * Shown when a human support agent has taken over the conversation.
 *
 * @param {{ visible: boolean }} props
 */
export default function HumanAssistBanner({ visible }) {
  if (!visible) return null
  return (
    <div
      className="border-b border-sky-200 bg-sky-50 px-4 py-2 text-center text-xs font-medium text-sky-900"
      role="status"
    >
      AI Assistant disabled. Human Support Agent is now handling this conversation.
    </div>
  )
}
