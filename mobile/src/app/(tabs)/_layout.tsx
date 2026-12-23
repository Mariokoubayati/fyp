import { Ionicons } from '@expo/vector-icons';
import { Tabs } from 'expo-router';
import { ColorValue, useWindowDimensions } from 'react-native';
import { ComponentProps } from 'react';

import { HeaderActions } from '@/components/HeaderActions';
import { colors } from '@/theme';

type IconName = ComponentProps<typeof Ionicons>['name'];

function tabIcon(focused: IconName, idle: IconName) {
  return function TabIcon({ focused: isFocused, color, size }: { focused: boolean; color: ColorValue; size: number }) {
    return <Ionicons name={isFocused ? focused : idle} size={size} color={color as string} />;
  };
}

export default function TabsLayout() {
  // Five labels do not fit at the default size on the smallest phones (iPhone SE, 320 pt): "Marketplace" gets cut.
  const { width } = useWindowDimensions();

  return (
    <Tabs
      screenOptions={{
        tabBarActiveTintColor: colors.primary,
        tabBarInactiveTintColor: colors.textMuted,
        // The label may not shrink, or letters like the g in "Lending" lose their tail.
        tabBarLabelStyle: { flexShrink: 0, lineHeight: 13, fontSize: width < 360 ? 9 : 10 },
        tabBarItemStyle: { paddingVertical: 2 },
      }}
    >
      <Tabs.Screen
        name="index"
        options={{ title: 'Home', tabBarIcon: tabIcon('home', 'home-outline'), headerRight: () => <HeaderActions /> }}
      />
      <Tabs.Screen name="groups" options={{ title: 'Campus', tabBarIcon: tabIcon('people', 'people-outline') }} />
      <Tabs.Screen name="market" options={{ title: 'Marketplace', tabBarIcon: tabIcon('pricetag', 'pricetag-outline') }} />
      <Tabs.Screen name="wallet" options={{ title: 'Lending', tabBarIcon: tabIcon('wallet', 'wallet-outline') }} />
      <Tabs.Screen name="profile" options={{ title: 'Profile', tabBarIcon: tabIcon('person', 'person-outline') }} />
    </Tabs>
  );
}
