import React, { useState, useCallback, useRef } from 'react';
import { 
  PhotoIcon,
  VideoCameraIcon,
  DocumentIcon,
  XMarkIcon,
  ArrowUpTrayIcon,
  EyeIcon,
  TrashIcon,
  CheckCircleIcon,
  ExclamationTriangleIcon
} from '@heroicons/react/24/outline';
import toast from 'react-hot-toast';

interface MediaFile {
  id?: number;
  file?: File;
  media_type: 'photo' | 'video' | 'document' | '360_view' | 'virtual_tour';
  file_path?: string;
  file_name: string;
  file_type: string;
  file_size: number;
  title?: string;
  description?: string;
  view_angle?: string;
  sort_order: number;
  is_primary?: boolean;
  preview_url?: string;
}

interface UsedCarMediaUploadProps {
  carId: number;
  existingMedia?: MediaFile[];
  onMediaUpdate?: (media: MediaFile[]) => void;
}

const UsedCarMediaUpload: React.FC<UsedCarMediaUploadProps> = ({ 
  carId, 
  existingMedia = [], 
  onMediaUpdate 
}) => {
  const [mediaFiles, setMediaFiles] = useState<MediaFile[]>(existingMedia);
  const [uploading, setUploading] = useState(false);
  const [dragActive, setDragActive] = useState(false);
  const fileInputRef = useRef<HTMLInputElement>(null);

  const mediaTypes = [
    { value: 'photo', label: 'Photos', icon: PhotoIcon, accept: 'image/*' },
    { value: 'video', label: 'Videos', icon: VideoCameraIcon, accept: 'video/*' },
    { value: 'document', label: 'Documents', icon: DocumentIcon, accept: '.pdf,.doc,.docx,.txt' },
    { value: '360_view', label: '360° View', icon: PhotoIcon, accept: 'image/*' },
    { value: 'virtual_tour', label: 'Virtual Tour', icon: VideoCameraIcon, accept: 'video/*' },
  ];

  const viewAngles = [
    { value: 'front', label: 'Front View' },
    { value: 'rear', label: 'Rear View' },
    { value: 'side_left', label: 'Left Side' },
    { value: 'side_right', label: 'Right Side' },
    { value: 'interior', label: 'Interior' },
    { value: 'engine', label: 'Engine Bay' },
    { value: 'dashboard', label: 'Dashboard' },
    { value: 'trunk', label: 'Trunk/Boot' },
    { value: 'wheel', label: 'Wheels' },
    { value: 'other', label: 'Other' },
  ];

  const [selectedMediaType, setSelectedMediaType] = useState<string>('photo');
  const [selectedViewAngle, setSelectedViewAngle] = useState<string>('');

  const handleDrag = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    if (e.type === 'dragenter' || e.type === 'dragover') {
      setDragActive(true);
    } else if (e.type === 'dragleave') {
      setDragActive(false);
    }
  }, []);

  const handleDrop = useCallback((e: React.DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    setDragActive(false);

    if (e.dataTransfer.files && e.dataTransfer.files[0]) {
      handleFiles(Array.from(e.dataTransfer.files));
    }
  }, [selectedMediaType]);

  const handleFileInput = (e: React.ChangeEvent<HTMLInputElement>) => {
    e.preventDefault();
    if (e.target.files && e.target.files[0]) {
      handleFiles(Array.from(e.target.files));
    }
  };

  const handleFiles = (files: File[]) => {
    const validFiles = files.filter(file => {
      const maxSize = 50 * 1024 * 1024; // 50MB
      if (file.size > maxSize) {
        toast.error(`${file.name} is too large. Maximum size is 50MB.`);
        return false;
      }
      return true;
    });

    const newMediaFiles: MediaFile[] = validFiles.map((file, index) => ({
      file,
      media_type: selectedMediaType as MediaFile['media_type'],
      file_name: file.name,
      file_type: file.type,
      file_size: file.size,
      view_angle: selectedViewAngle || undefined,
      sort_order: mediaFiles.length + index,
      is_primary: selectedMediaType === 'photo' && mediaFiles.filter(m => m.media_type === 'photo').length === 0 && index === 0,
      preview_url: URL.createObjectURL(file)
    }));

    setMediaFiles(prev => [...prev, ...newMediaFiles]);
  };

  const removeFile = (index: number) => {
    const fileToRemove = mediaFiles[index];
    if (fileToRemove.preview_url) {
      URL.revokeObjectURL(fileToRemove.preview_url);
    }
    
    const updatedFiles = mediaFiles.filter((_, i) => i !== index);
    setMediaFiles(updatedFiles);
    
    if (onMediaUpdate) {
      onMediaUpdate(updatedFiles);
    }
  };

  const setPrimary = (index: number) => {
    if (mediaFiles[index].media_type !== 'photo') return;
    
    const updatedFiles = mediaFiles.map((file, i) => ({
      ...file,
      is_primary: i === index && file.media_type === 'photo'
    }));
    
    setMediaFiles(updatedFiles);
  };

  const updateFileInfo = (index: number, field: keyof MediaFile, value: any) => {
    const updatedFiles = mediaFiles.map((file, i) => 
      i === index ? { ...file, [field]: value } : file
    );
    setMediaFiles(updatedFiles);
  };

  const uploadFiles = async () => {
    const filesToUpload = mediaFiles.filter(file => file.file && !file.id);
    
    if (filesToUpload.length === 0) {
      toast.error('No new files to upload');
      return;
    }

    setUploading(true);

    try {
      for (const mediaFile of filesToUpload) {
        const formData = new FormData();
        formData.append('files[]', mediaFile.file!);
        formData.append('media_type', mediaFile.media_type);
        formData.append('titles[]', mediaFile.title || mediaFile.file_name);
        formData.append('descriptions[]', mediaFile.description || '');
        
        if (mediaFile.view_angle) {
          formData.append('view_angle', mediaFile.view_angle);
        }

        const response = await fetch(`/api/v1/admin/used-cars/${carId}/media`, {
          method: 'POST',
          headers: {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
          },
          body: formData
        });

        const data = await response.json();
        
        if (!data.success) {
          throw new Error(data.message || 'Upload failed');
        }
      }

      toast.success('Files uploaded successfully');
      
      // Refresh the media list
      if (onMediaUpdate) {
        // Fetch updated media from server
        const response = await fetch(`/api/v1/admin/used-cars/${carId}`, {
          headers: {
            'Authorization': `Bearer ${localStorage.getItem('token')}`,
            'Accept': 'application/json',
          }
        });
        
        const carData = await response.json();
        if (carData.success && carData.data.media) {
          setMediaFiles(carData.data.media);
          onMediaUpdate(carData.data.media);
        }
      }
      
    } catch (error) {
      console.error('Upload error:', error);
      toast.error('Failed to upload files');
    } finally {
      setUploading(false);
    }
  };

  const getFilePreview = (file: MediaFile) => {
    if (file.preview_url) {
      return file.preview_url;
    }
    
    if (file.file_path) {
      return `/storage/${file.file_path}`;
    }
    
    return null;
  };

  const getFileIcon = (mediaType: string) => {
    const type = mediaTypes.find(t => t.value === mediaType);
    const IconComponent = type?.icon || DocumentIcon;
    return <IconComponent className="h-8 w-8 text-[#116338]" />;
  };

  const formatFileSize = (bytes: number) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
  };

  return (
    <div className="bg-white shadow rounded-lg">
      <div className="px-6 py-4 border-b border-gray-200">
        <div className="flex items-center justify-between">
          <div>
            <h3 className="text-lg font-medium text-[#172b16]">Media Management</h3>
            <p className="mt-1 text-sm text-gray-600">
              Upload photos, videos, and documents for this used car
            </p>
          </div>
          {mediaFiles.some(f => f.file && !f.id) && (
            <button
              onClick={uploadFiles}
              disabled={uploading}
              className="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-[#116338] hover:bg-[#0d4e2a] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#116338] disabled:opacity-50"
            >
              {uploading && <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>}
              Upload Files
            </button>
          )}
        </div>
      </div>

      <div className="px-6 py-4">
        {/* Upload Controls */}
        <div className="mb-6">
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                Media Type
              </label>
              <select
                value={selectedMediaType}
                onChange={(e) => setSelectedMediaType(e.target.value)}
                className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
              >
                {mediaTypes.map((type) => (
                  <option key={type.value} value={type.value}>
                    {type.label}
                  </option>
                ))}
              </select>
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">
                View Angle (for photos)
              </label>
              <select
                value={selectedViewAngle}
                onChange={(e) => setSelectedViewAngle(e.target.value)}
                className="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#116338] focus:border-transparent"
                disabled={selectedMediaType !== 'photo'}
              >
                <option value="">Select View Angle</option>
                {viewAngles.map((angle) => (
                  <option key={angle.value} value={angle.value}>
                    {angle.label}
                  </option>
                ))}
              </select>
            </div>

            <div className="flex items-end">
              <button
                onClick={() => fileInputRef.current?.click()}
                className="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#116338]"
              >
                <ArrowUpTrayIcon className="h-4 w-4 mr-2" />
                Choose Files
              </button>
            </div>
          </div>

          {/* Drag and Drop Area */}
          <div
            className={`relative border-2 border-dashed rounded-lg p-6 ${
              dragActive 
                ? 'border-[#116338] bg-green-50' 
                : 'border-gray-300 hover:border-gray-400'
            }`}
            onDragEnter={handleDrag}
            onDragLeave={handleDrag}
            onDragOver={handleDrag}
            onDrop={handleDrop}
          >
            <div className="text-center">
              <ArrowUpTrayIcon className="mx-auto h-12 w-12 text-gray-400" />
              <div className="mt-4">
                <p className="text-sm text-gray-600">
                  <span className="font-medium text-[#116338] cursor-pointer" onClick={() => fileInputRef.current?.click()}>
                    Click to upload
                  </span>
                  {' '}or drag and drop
                </p>
                <p className="text-xs text-gray-500 mt-1">
                  {selectedMediaType === 'photo' && 'PNG, JPG, JPEG up to 50MB'}
                  {selectedMediaType === 'video' && 'MP4, AVI, MOV up to 50MB'}
                  {selectedMediaType === 'document' && 'PDF, DOC, DOCX, TXT up to 50MB'}
                </p>
              </div>
            </div>
            
            <input
              ref={fileInputRef}
              type="file"
              multiple
              accept={mediaTypes.find(t => t.value === selectedMediaType)?.accept}
              onChange={handleFileInput}
              className="hidden"
            />
          </div>
        </div>

        {/* Media Files List */}
        {mediaFiles.length > 0 && (
          <div>
            <h4 className="text-sm font-medium text-gray-700 mb-4">
              Uploaded Files ({mediaFiles.length})
            </h4>
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              {mediaFiles.map((file, index) => (
                <div key={index} className="border border-gray-200 rounded-lg p-4">
                  {/* File Preview */}
                  <div className="mb-3">
                    {file.media_type === 'photo' && getFilePreview(file) ? (
                      <div className="relative">
                        <img
                          src={getFilePreview(file)!}
                          alt={file.file_name}
                          className="w-full h-32 object-cover rounded"
                          onError={(e) => {
                            (e.target as HTMLImageElement).src = '/images/default-used-car.jpg';
                          }}
                        />
                        {file.is_primary && (
                          <span className="absolute top-2 right-2 bg-[#116338] text-white px-2 py-1 rounded text-xs font-medium">
                            Primary
                          </span>
                        )}
                      </div>
                    ) : (
                      <div className="flex items-center justify-center h-32 bg-gray-100 rounded">
                        {getFileIcon(file.media_type)}
                      </div>
                    )}
                  </div>

                  {/* File Info */}
                  <div className="space-y-2">
                    <input
                      type="text"
                      value={file.title || file.file_name}
                      onChange={(e) => updateFileInfo(index, 'title', e.target.value)}
                      className="w-full text-sm border border-gray-300 rounded px-2 py-1 focus:outline-none focus:ring-1 focus:ring-[#116338]"
                      placeholder="File title"
                    />
                    
                    <textarea
                      value={file.description || ''}
                      onChange={(e) => updateFileInfo(index, 'description', e.target.value)}
                      className="w-full text-xs border border-gray-300 rounded px-2 py-1 focus:outline-none focus:ring-1 focus:ring-[#116338]"
                      rows={2}
                      placeholder="Description (optional)"
                    />
                    
                    <div className="flex items-center justify-between text-xs text-gray-500">
                      <span>{formatFileSize(file.file_size)}</span>
                      <span className="capitalize">{file.media_type.replace('_', ' ')}</span>
                    </div>
                    
                    {file.view_angle && (
                      <div className="text-xs text-[#116338] font-medium">
                        {viewAngles.find(a => a.value === file.view_angle)?.label}
                      </div>
                    )}
                  </div>

                  {/* Actions */}
                  <div className="flex items-center justify-between mt-3 pt-3 border-t border-gray-200">
                    <div className="flex items-center space-x-2">
                      {file.media_type === 'photo' && !file.is_primary && (
                        <button
                          onClick={() => setPrimary(index)}
                          className="text-xs text-[#116338] hover:text-[#0d4e2a] font-medium"
                          title="Set as primary image"
                        >
                          Set Primary
                        </button>
                      )}
                      
                      {file.id && (
                        <div className="flex items-center text-green-600">
                          <CheckCircleIcon className="h-3 w-3 mr-1" />
                          <span className="text-xs">Uploaded</span>
                        </div>
                      )}
                      
                      {file.file && !file.id && (
                        <div className="flex items-center text-yellow-600">
                          <ExclamationTriangleIcon className="h-3 w-3 mr-1" />
                          <span className="text-xs">Pending</span>
                        </div>
                      )}
                    </div>

                    <div className="flex items-center space-x-1">
                      {getFilePreview(file) && (
                        <button
                          onClick={() => window.open(getFilePreview(file)!, '_blank')}
                          className="text-gray-400 hover:text-gray-600"
                          title="Preview"
                        >
                          <EyeIcon className="h-4 w-4" />
                        </button>
                      )}
                      
                      <button
                        onClick={() => removeFile(index)}
                        className="text-red-400 hover:text-red-600"
                        title="Remove file"
                      >
                        <TrashIcon className="h-4 w-4" />
                      </button>
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default UsedCarMediaUpload;