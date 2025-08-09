import React from 'react';
import { 
  LayoutDashboard, 
  Car, 
  Users, 
  FileText, 
  CheckSquare, 
  Clock, 
  AlertCircle,
  BarChart3,
  Settings,
  Database,
  Tags,
  Image,
  MessageSquare,
  Shield
} from 'lucide-react';
import { useAuth } from '../hooks/useAuth';
import { useLocation } from 'react-router-dom';

interface NavigationItem {
  name: string;
  href: string;
  icon: React.ComponentType<any>;
  badge?: number;
  roles?: string[]; // Roles that can access this item
  submenu?: NavigationItem[];
}

const AdminNavigation: React.FC = () => {
  const { user } = useAuth();
  const location = useLocation();

  const navigationItems: NavigationItem[] = [
    {
      name: 'Dashboard',
      href: '/admin/dashboard',
      icon: LayoutDashboard,
      roles: ['admin', 'super_admin', 'moderator']
    },
    
    // Approval System - Main feature for all roles
    {
      name: 'Approvals',
      href: '/admin/approvals',
      icon: CheckSquare,
      badge: user?.can_approve ? user.pending_approvals_count : user?.my_requests_count,
      roles: ['admin', 'super_admin', 'moderator'],
      submenu: [
        {
          name: user?.can_approve ? 'All Requests' : 'My Requests',
          href: user?.can_approve ? '/admin/approvals' : '/admin/approvals/my-requests',
          icon: Clock,
          roles: ['admin', 'super_admin', 'moderator']
        },
        ...(user?.can_approve ? [
          {
            name: 'Pending Review',
            href: '/admin/approvals?status=pending',
            icon: AlertCircle,
            badge: user.pending_approvals_count,
            roles: ['admin', 'super_admin']
          },
          {
            name: 'High Priority',
            href: '/admin/approvals?priority=high',
            icon: AlertCircle,
            roles: ['admin', 'super_admin']
          }
        ] : []),
        {
          name: 'Statistics',
          href: '/admin/approvals/stats',
          icon: BarChart3,
          roles: ['admin', 'super_admin']
        }
      ]
    },

    // Cars Management
    {
      name: 'Cars',
      href: '/admin/cars',
      icon: Car,
      roles: ['admin', 'super_admin', 'moderator'],
      submenu: [
        {
          name: 'New Cars',
          href: '/admin/cars/new',
          icon: Car,
          roles: ['admin', 'super_admin', 'moderator']
        },
        {
          name: 'Used Cars',
          href: '/admin/cars/used',
          icon: Car,
          roles: ['admin', 'super_admin', 'moderator']
        },
        {
          name: 'Brands',
          href: '/admin/cars/brands',
          icon: Tags,
          roles: ['admin', 'super_admin']
        },
        {
          name: 'Body Types',
          href: '/admin/cars/body-types',
          icon: Database,
          roles: ['admin', 'super_admin']
        }
      ]
    },

    // Content Management
    {
      name: 'Content',
      href: '/admin/content',
      icon: FileText,
      roles: ['admin', 'super_admin', 'moderator'],
      submenu: [
        {
          name: 'Blog Posts',
          href: '/admin/content/blogs',
          icon: FileText,
          roles: ['admin', 'super_admin', 'moderator']
        },
        {
          name: 'Pages',
          href: '/admin/content/pages',
          icon: FileText,
          roles: ['admin', 'super_admin']
        },
        {
          name: 'Media Library',
          href: '/admin/content/media',
          icon: Image,
          roles: ['admin', 'super_admin', 'moderator']
        }
      ]
    },

    // User Management - Admin only
    {
      name: 'Users',
      href: '/admin/users',
      icon: Users,
      roles: ['admin', 'super_admin']
    },

    // Comments & Reviews
    {
      name: 'Comments',
      href: '/admin/comments',
      icon: MessageSquare,
      roles: ['admin', 'super_admin', 'moderator']
    },

    // System Settings - Super Admin only
    {
      name: 'Settings',
      href: '/admin/settings',
      icon: Settings,
      roles: ['super_admin'],
      submenu: [
        {
          name: 'General',
          href: '/admin/settings/general',
          icon: Settings,
          roles: ['super_admin']
        },
        {
          name: 'Roles & Permissions',
          href: '/admin/settings/roles',
          icon: Shield,
          roles: ['super_admin']
        },
        {
          name: 'System',
          href: '/admin/settings/system',
          icon: Database,
          roles: ['super_admin']
        }
      ]
    }
  ];

  const canAccessItem = (item: NavigationItem): boolean => {
    if (!item.roles) return true;
    if (!user) return false;
    
    // Check if user has the role (from single role field)
    if (user.role && item.roles.includes(user.role)) {
      return true;
    }
    
    // Also check if user has roles array (for future compatibility)
    if (user.roles && Array.isArray(user.roles)) {
      return item.roles.some(role => user.roles?.includes(role));
    }
    
    return false;
  };

  const isActiveRoute = (href: string): boolean => {
    return location.pathname === href || location.pathname.startsWith(href + '/');
  };

  const renderNavigationItem = (item: NavigationItem, isSubmenu = false) => {
    if (!canAccessItem(item)) return null;

    const isActive = isActiveRoute(item.href);
    const hasSubmenu = item.submenu && item.submenu.length > 0;
    const [isExpanded, setIsExpanded] = React.useState(isActive);

    const Icon = item.icon;

    return (
      <div key={item.name}>
        <div
          className={`
            flex items-center justify-between px-3 py-2 rounded-lg transition-colors cursor-pointer
            ${isActive 
              ? 'bg-green-100 text-green-700 border-r-2 border-green-600' 
              : 'text-gray-700 hover:bg-gray-100'
            }
            ${isSubmenu ? 'ml-4 text-sm' : ''}
          `}
          onClick={() => {
            if (hasSubmenu) {
              setIsExpanded(!isExpanded);
            } else {
              // Navigate to the route
              window.location.href = item.href;
            }
          }}
        >
          <div className="flex items-center space-x-3">
            <Icon className={`h-5 w-5 ${isSubmenu ? 'h-4 w-4' : ''}`} />
            <span className="font-medium">{item.name}</span>
            {item.badge && item.badge > 0 && (
              <span className="bg-red-500 text-white text-xs rounded-full px-2 py-0.5 min-w-[20px] text-center">
                {item.badge > 99 ? '99+' : item.badge}
              </span>
            )}
          </div>
          
          {hasSubmenu && (
            <div className={`transform transition-transform ${isExpanded ? 'rotate-90' : ''}`}>
              <svg className="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
              </svg>
            </div>
          )}
        </div>

        {/* Submenu */}
        {hasSubmenu && isExpanded && (
          <div className="ml-2 mt-1 space-y-1">
            {item.submenu?.map(subItem => renderNavigationItem(subItem, true))}
          </div>
        )}
      </div>
    );
  };

  return (
    <nav className="flex-1 px-4 py-4 space-y-2 overflow-y-auto">
      {/* User Role Badge */}
      <div className="mb-4 p-3 bg-gray-50 rounded-lg">
        <div className="text-sm text-gray-600">Logged in as</div>
        <div className="text-sm font-semibold text-gray-900 capitalize">
          {user?.role?.replace('_', ' ')}
        </div>
        {user?.can_approve && (
          <div className="text-xs text-green-600 mt-1">
            ✓ Can approve content
          </div>
        )}
      </div>

      {/* Navigation Items */}
      {navigationItems.map(item => renderNavigationItem(item))}
    </nav>
  );
};

export default AdminNavigation;