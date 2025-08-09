import React, { useState, useEffect } from 'react';
import { X, Bell, CheckCircle, AlertCircle, Clock, User, Car, FileText } from 'lucide-react';
import { useAuth } from '../hooks/useAuth';

interface Notification {
  id: number;
  type: string;
  title: string;
  message: string;
  data: any;
  is_read: boolean;
  created_at: string;
  created_ago: string;
}

interface NotificationCenterProps {
  onClose: () => void;
}

const NotificationCenter: React.FC<NotificationCenterProps> = ({ onClose }) => {
  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [loading, setLoading] = useState(true);
  const [filter, setFilter] = useState<'all' | 'unread'>('all');
  const { user } = useAuth();

  useEffect(() => {
    fetchNotifications();
  }, []);

  const fetchNotifications = async () => {
    try {
      const response = await fetch('/api/v1/admin/notifications', {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });
      if (response.ok) {
        const data = await response.json();
        setNotifications(data.notifications || []);
      }
    } catch (error) {
      console.error('Failed to fetch notifications:', error);
    } finally {
      setLoading(false);
    }
  };

  const markAsRead = async (notificationId: number) => {
    try {
      await fetch(`/api/v1/admin/notifications/${notificationId}/read`, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });
      
      setNotifications(prev => 
        prev.map(notif => 
          notif.id === notificationId 
            ? { ...notif, is_read: true }
            : notif
        )
      );
    } catch (error) {
      console.error('Failed to mark notification as read:', error);
    }
  };

  const markAllAsRead = async () => {
    try {
      await fetch('/api/v1/admin/notifications/mark-all-read', {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'include'
      });
      
      setNotifications(prev => 
        prev.map(notif => ({
          ...notif,
          is_read: true
        }))
      );
    } catch (error) {
      console.error('Failed to mark all notifications as read:', error);
    }
  };

  const getNotificationIcon = (type: string) => {
    switch (type) {
      case 'new_request':
        return <Bell className="h-5 w-5 text-blue-600" />;
      case 'request_approved':
        return <CheckCircle className="h-5 w-5 text-green-500" />;
      case 'request_rejected':
        return <AlertCircle className="h-5 w-5 text-red-500" />;
      case 'request_complete':
        return <CheckCircle className="h-5 w-5 text-green-600" />;
      case 'request_cancelled':
        return <AlertCircle className="h-5 w-5 text-gray-500" />;
      case 'profile_updated':
        return <User className="h-5 w-5 text-blue-500" />;
      case 'password_changed':
        return <User className="h-5 w-5 text-green-500" />;
      default:
        return <Bell className="h-5 w-5 text-gray-500" />;
    }
  };

  const getNotificationColor = (type: string) => {
    switch (type) {
      case 'new_request': return 'border-l-blue-500 bg-blue-50';
      case 'request_approved': return 'border-l-green-500 bg-green-50';
      case 'request_rejected': return 'border-l-red-500 bg-red-50';
      case 'request_complete': return 'border-l-green-600 bg-green-50';
      case 'request_cancelled': return 'border-l-gray-500 bg-gray-50';
      case 'profile_updated': return 'border-l-blue-500 bg-blue-50';
      case 'password_changed': return 'border-l-green-500 bg-green-50';
      default: return 'border-l-gray-300 bg-gray-50';
    }
  };

  const filteredNotifications = notifications.filter(notif => {
    if (filter === 'unread') return !notif.is_read;
    return true;
  });

  const unreadCount = notifications.filter(notif => !notif.is_read).length;

  const handleNotificationClick = (notification: Notification) => {
    // Mark as read
    if (!notification.is_read) {
      markAsRead(notification.id);
    }

    // Handle navigation based on notification type
    if (notification.type === 'new_request' && notification.data?.request_id) {
      // Navigate to the test drive request (you may need to create this route)
      window.location.href = `/admin/test-drives/${notification.data.request_id}`;
    }
  };

  // Use the created_ago field from the API response
  const formatTimeAgo = (createdAgo: string) => {
    return createdAgo;
  };

  return (
    <div className="absolute right-0 mt-2 w-96 bg-white rounded-lg shadow-xl border border-gray-200 z-50">
      {/* Header */}
      <div className="px-4 py-3 border-b border-gray-200">
        <div className="flex items-center justify-between">
          <div className="flex items-center space-x-2">
            <Bell className="h-5 w-5 text-gray-600" />
            <h3 className="font-semibold text-gray-900">Notifications</h3>
            {unreadCount > 0 && (
              <span className="bg-red-500 text-white text-xs rounded-full px-2 py-0.5">
                {unreadCount}
              </span>
            )}
          </div>
          <button
            onClick={onClose}
            className="p-1 text-gray-400 hover:text-gray-600"
          >
            <X className="h-5 w-5" />
          </button>
        </div>

        {/* Filter Tabs */}
        <div className="flex space-x-4 mt-3">
          <button
            onClick={() => setFilter('all')}
            className={`text-sm px-2 py-1 rounded ${
              filter === 'all' 
                ? 'bg-green-100 text-green-700' 
                : 'text-gray-600 hover:text-gray-900'
            }`}
          >
            All ({notifications.length})
          </button>
          <button
            onClick={() => setFilter('unread')}
            className={`text-sm px-2 py-1 rounded ${
              filter === 'unread' 
                ? 'bg-green-100 text-green-700' 
                : 'text-gray-600 hover:text-gray-900'
            }`}
          >
            Unread ({unreadCount})
          </button>
          {unreadCount > 0 && (
            <button
              onClick={markAllAsRead}
              className="text-sm text-green-600 hover:text-green-800 ml-auto"
            >
              Mark all read
            </button>
          )}
        </div>
      </div>

      {/* Notifications List */}
      <div className="max-h-96 overflow-y-auto">
        {loading ? (
          <div className="p-4 text-center text-gray-500">
            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-green-600 mx-auto"></div>
            <p className="mt-2">Loading notifications...</p>
          </div>
        ) : filteredNotifications.length === 0 ? (
          <div className="p-4 text-center text-gray-500">
            <Bell className="h-12 w-12 text-gray-300 mx-auto mb-2" />
            <p>No notifications</p>
          </div>
        ) : (
          <div className="divide-y divide-gray-100">
            {filteredNotifications.map((notification) => (
              <div
                key={notification.id}
                onClick={() => handleNotificationClick(notification)}
                className={`
                  p-4 border-l-4 cursor-pointer transition-colors hover:bg-gray-50
                  ${getNotificationColor(notification.type)}
                  ${!notification.is_read ? 'font-medium' : 'opacity-75'}
                `}
              >
                <div className="flex items-start space-x-3">
                  <div className="flex-shrink-0 mt-0.5">
                    {getNotificationIcon(notification.type)}
                  </div>
                  
                  <div className="flex-1 min-w-0">
                    <div className="text-sm text-gray-900 mb-1">
                      {notification.title}
                    </div>
                    <div className="text-sm text-gray-600 mb-2">
                      {notification.message}
                    </div>
                    
                    <div className="flex items-center justify-between text-xs text-gray-500">
                      <span>
                        {notification.data?.user_name && (
                          <span className="flex items-center">
                            <User className="h-3 w-3 mr-1" />
                            {notification.data.user_name}
                          </span>
                        )}
                        {notification.data?.car_name && (
                          <span className="flex items-center ml-2">
                            <Car className="h-3 w-3 mr-1" />
                            {notification.data.car_name}
                          </span>
                        )}
                      </span>
                      <span>{formatTimeAgo(notification.created_ago)}</span>
                    </div>
                  </div>

                  {!notification.is_read && (
                    <div className="w-2 h-2 bg-blue-500 rounded-full flex-shrink-0 mt-2"></div>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Footer */}
      {filteredNotifications.length > 0 && (
        <div className="px-4 py-3 border-t border-gray-200 text-center">
          <a 
            href="/admin/notifications" 
            className="text-sm text-green-600 hover:text-green-800 font-medium"
          >
            View all notifications
          </a>
        </div>
      )}
    </div>
  );
};

export default NotificationCenter;